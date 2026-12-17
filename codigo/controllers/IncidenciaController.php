<?php

namespace app\controllers;

use Yii;
use app\models\Incidencia;
use app\models\IncidenciaSearch;
use app\models\Reserva;
use app\models\Comentario;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\HtmlPurifier;

class IncidenciaController extends Controller
{
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            // Usuarios registrados (@) acceden a su bandeja, envían consultas y borran sus avisos
                            'actions' => ['index', 'view', 'create', 'delete', 'marcar-leida'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo el administrador puede editar registros o aceptar/cerrar incidencias de moderación
                            'actions' => ['update', 'aceptar'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && $u->esAdministrador();
                            },
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'marcar-leida' => ['POST'],
                        'aceptar' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new IncidenciaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        // Si el usuario actual es el destinatario (o admin en cola de moderación), marcar fecha_lectura
        if ($this->puedeMarcarLeida($model) && $model->fecha_lectura === null) {
            $model->fecha_lectura = date('Y-m-d H:i:s');
            $model->save(false, ['fecha_lectura']);
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Envío de consulta/denuncia a administración (usuarios) o envío de aviso/notificación (admin)
     */
    public function actionCreate()
    {
        $model = new Incidencia();
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Incidencia']) && is_array($post['Incidencia'])) {
                unset(
                    $post['Incidencia']['id_incidencia'],
                    $post['Incidencia']['fecha_hora'],
                    $post['Incidencia']['fecha_lectura'],
                    $post['Incidencia']['fecha_aceptacion_moderador']
                );
                if (!$esAdmin) {
                    unset(
                        $post['Incidencia']['id_usuario_origen'],
                        $post['Incidencia']['id_usuario_destino']
                    );
                }
            }

            if ($model->load($post)) {
                $this->normalizarReferenciasNull($model);
                $model->fecha_lectura = null;
                $model->fecha_aceptacion_moderador = null;
                $model->texto = trim(HtmlPurifier::process((string) $model->texto));

                if (!$esAdmin) {
                    // Evitar suplantación de remitente, destino o tipos internos
                    $model->id_usuario_origen = (int) $usuario->id_usuario;
                    $model->id_usuario_destino = null; // Cola de moderación
                    if (!in_array($model->clase, ['C', 'D'], true)) {
                        $model->clase = 'C';
                    }
                }
                // Si es administrador y dejó id_usuario_origen vacío, se guarda NULL (mensaje del sistema)

                if (
                    $this->validarCoherenciaReferencias($model, $esAdmin, (int) $usuario->id_usuario)
                    && $model->save()
                ) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Mensaje enviado correctamente.'));
                    return $this->redirect(['index']);
                }
            }
        } else {
            $model->loadDefaultValues();
            if (!$esAdmin) {
                $model->clase = 'C'; // C = Consulta
            } else {
                // Preseleccionar al administrador; puede vaciarlo para enviar como mensaje del sistema
                $model->id_usuario_origen = (int) $usuario->id_usuario;
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Marcar manualmente una notificación como leída desde la bandeja
     */
    public function actionMarcarLeida($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if (!$this->puedeMarcarLeida($model)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Solo el destinatario puede marcar este mensaje como leído.'));
        } elseif ($model->fecha_lectura === null) {
            $model->fecha_lectura = date('Y-m-d H:i:s');
            $model->save(false, ['fecha_lectura']);
            Yii::$app->session->setFlash('success', Yii::t('app', 'Mensaje marcado como leído.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * Aceptar / dar por revisada una denuncia o consulta en la cola de moderación (solo Admin)
     */
    public function actionAceptar($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if ($model->fecha_aceptacion_moderador === null) {
            $model->fecha_aceptacion_moderador = date('Y-m-d H:i:s');
            $model->save(false, ['fecha_aceptacion_moderador']);
            Yii::$app->session->setFlash('success', Yii::t('app', 'Incidencia marcada como revisada y aceptada.'));
        } else {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Esta incidencia ya estaba marcada como revisada.'));
        }

        return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
    }

    public function actionUpdate($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);
        $usuario = Yii::$app->user->identity;
        $fechaHoraOriginal = $model->fecha_hora;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Incidencia']) && is_array($post['Incidencia'])) {
                unset($post['Incidencia']['id_incidencia'], $post['Incidencia']['fecha_hora']);
            }

            if ($model->load($post)) {
                $model->fecha_hora = $fechaHoraOriginal;
                $this->normalizarReferenciasNull($model);
                $model->fecha_lectura = $this->normalizarFechaHora($model->fecha_lectura);
                $model->fecha_aceptacion_moderador = $this->normalizarFechaHora($model->fecha_aceptacion_moderador);
                $model->texto = trim(HtmlPurifier::process((string) $model->texto));

                if (
                    $this->validarCoherenciaReferencias($model, true, (int) $usuario->id_usuario)
                    && $model->save()
                ) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Incidencia actualizada correctamente.'));
                    return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esDestinatario = (
            $usuario !== null
            && $model->id_usuario_destino !== null
            && (int) $model->id_usuario_destino === (int) $usuario->id_usuario
        );

        // Un usuario normal solo puede borrar notificaciones recibidas en su bandeja, nunca denuncias enviadas
        if (!$esAdmin && !$esDestinatario) {
            throw new ForbiddenHttpException(Yii::t('app', 'No puedes eliminar este registro.'));
        }

        if ($model->delete() !== false) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Registro eliminado de la bandeja.'));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el registro.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * Comprueba si el usuario conectado puede marcar la incidencia como leída
     */
    protected function puedeMarcarLeida(Incidencia $model)
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            return false;
        }
        if ($model->id_usuario_destino !== null && (int) $model->id_usuario_destino === (int) $usuario->id_usuario) {
            return true;
        }
        return $usuario->esAdministrador() && $model->id_usuario_destino === null;
    }

    /**
     * Convierte cadenas vacías en claves foráneas anulables a NULL
     */
    protected function normalizarReferenciasNull(Incidencia $model)
    {
        foreach (['id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario'] as $attr) {
            if ($model->$attr === '' || $model->$attr === '0' || $model->$attr === 0) {
                $model->$attr = null;
            }
        }
    }

    /**
     * Valida la coherencia entre reserva, comentario y negocio (y la titularidad de reserva en no-admins)
     */
    protected function validarCoherenciaReferencias(Incidencia $model, bool $esAdmin, int $userId)
    {
        $valido = true;

        if ($model->id_reserva !== null) {
            $reserva = Reserva::findOne((int) $model->id_reserva);
            if ($reserva !== null) {
                if (!$esAdmin) {
                    $esCliente = ((int) $reserva->id_usuario === $userId);
                    $esGestor = ($reserva->negocio !== null && (int) $reserva->negocio->id_usuario_gestor === $userId);
                    if (!$esCliente && !$esGestor) {
                        $model->addError('id_reserva', Yii::t('app', 'No puedes vincular una reserva que no te pertenece.'));
                        $valido = false;
                    }
                }
                if ($model->id_negocio === null) {
                    $model->id_negocio = $reserva->id_negocio;
                } elseif ((int) $model->id_negocio !== (int) $reserva->id_negocio) {
                    $model->addError('id_negocio', Yii::t('app', 'El negocio no coincide con la reserva indicada.'));
                    $valido = false;
                }
            }
        }

        if ($model->id_comentario !== null) {
            $comentario = Comentario::findOne((int) $model->id_comentario);
            if ($comentario !== null) {
                if ($model->id_negocio === null) {
                    $model->id_negocio = $comentario->id_negocio;
                } elseif ((int) $model->id_negocio !== (int) $comentario->id_negocio) {
                    $model->addError('id_negocio', Yii::t('app', 'El negocio no coincide con el comentario indicado.'));
                    $valido = false;
                }
            }
        }

        return $valido;
    }

    protected function normalizarFechaHora($valor)
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        $limpio = str_replace('T', ' ', $valor);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            $dt = \DateTime::createFromFormat($fmt, $limpio);
            $errors = \DateTime::getLastErrors();
            $sinErrores = ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
            if ($dt !== false && $sinErrores) {
                return $dt->format('Y-m-d H:i:s');
            }
        }

        return $valor;
    }

    protected function findModel($id_incidencia)
    {
        $model = Incidencia::findOne(['id_incidencia' => $id_incidencia]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esDestinatario = (
            $usuario !== null
            && $model->id_usuario_destino !== null
            && (int) $model->id_usuario_destino === (int) $usuario->id_usuario
        );
        $esRemitente = (
            $usuario !== null
            && $model->id_usuario_origen !== null
            && (int) $model->id_usuario_origen === (int) $usuario->id_usuario
        );

        if (!$esAdmin && !$esDestinatario && !$esRemitente) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para ver esta incidencia.'));
        }

        return $model;
    }
}