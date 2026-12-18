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
                            'actions' => ['index', 'view', 'create', 'delete', 'marcar-leida'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            'actions' => ['update', 'aceptar'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function () {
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

    public function actionView(int $id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if ($this->puedeMarcarLeida($model) && !$model->esLeida) {
            $model->marcarLeida();
        }

        return $this->render('view', ['model' => $model]);
    }

    public function actionCreate()
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        $model = new Incidencia([
            'scenario' => $esAdmin ? Incidencia::SCENARIO_ADMIN : Incidencia::SCENARIO_DEFAULT,
        ]);
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->fecha_lectura = null;
            $model->fecha_aceptacion_moderador = null;
            $model->texto = $this->sanitizarTexto($model->texto);

            if (!$esAdmin) {
                $model->id_usuario_origen = (int) $usuario->id_usuario;
                $model->id_usuario_destino = null;
                if (!in_array($model->clase, [Incidencia::CLASE_CONSULTA, Incidencia::CLASE_DENUNCIA], true)) {
                    $model->clase = Incidencia::CLASE_CONSULTA;
                }
            }

            $esValido = $model->validate();
            $coherente = $this->validarCoherenciaReferencias($model, $esAdmin, (int) $usuario->id_usuario);

            if ($esValido && $coherente && $model->save(false)) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Mensaje enviado correctamente.'));
                return $this->redirect(['index']);
            }
        } elseif (!$esAdmin) {
            $model->clase = Incidencia::CLASE_CONSULTA;
        } else {
            $model->id_usuario_origen = (int) $usuario->id_usuario;
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionMarcarLeida(int $id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if (!$this->puedeMarcarLeida($model)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Solo el destinatario puede marcar este mensaje como leído.'));
        } elseif (!$model->esLeida) {
            if ($model->marcarLeida()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Mensaje marcado como leído.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo marcar el mensaje como leído.'));
            }
        }

        return $this->redirect(['index']);
    }

    public function actionAceptar(int $id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if ($model->fecha_aceptacion_moderador !== null) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Esta incidencia ya estaba marcada como revisada.'));
        } elseif ($model->aceptarModerador()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Incidencia marcada como revisada y aceptada.'));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar la incidencia.'));
        }

        return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
    }

    public function actionUpdate(int $id_incidencia)
    {
        $model = $this->findModel($id_incidencia);
        $model->scenario = Incidencia::SCENARIO_ADMIN;
        $usuario = Yii::$app->user->identity;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->texto = $this->sanitizarTexto($model->texto);

            $esValido = $model->validate();
            $coherente = $this->validarCoherenciaReferencias($model, true, (int) $usuario->id_usuario);

            if ($esValido && $coherente && $model->save(false)) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Incidencia actualizada correctamente.'));
                return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_incidencia)
    {
        $model = $this->findModel($id_incidencia);
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();
        $esDestinatario = $model->id_usuario_destino !== null
            && (int) $model->id_usuario_destino === (int) $usuario->id_usuario;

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

    protected function puedeMarcarLeida(Incidencia $model): bool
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

    protected function sanitizarTexto($valor)
    {
        if (!is_string($valor)) {
            return $valor;
        }

        $limpio = trim(HtmlPurifier::process($valor, [
            'AutoFormat.RemoveEmpty' => true,
            'AutoFormat.RemoveEmpty.RemoveNbsp' => true,
        ]));
        $plano = html_entity_decode(strip_tags($limpio), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\xc2\xa0/', ' ', $plano)) === '' ? '' : $limpio;
    }

    protected function validarCoherenciaReferencias(Incidencia $model, bool $esAdmin, int $userId): bool
    {
        $valido = true;

        if (!$model->hasErrors('id_reserva') && $model->id_reserva !== null) {
            $reserva = Reserva::find()
                ->with('negocio')
                ->where(['id_reserva' => (int) $model->id_reserva])
                ->one();

            if ($reserva !== null) {
                $autorizado = true;
                if (!$esAdmin) {
                    $esCliente = (int) $reserva->id_usuario === $userId;
                    $esGestor = $reserva->negocio !== null && (int) $reserva->negocio->id_usuario_gestor === $userId;
                    if (!$esCliente && !$esGestor) {
                        $model->addError('id_reserva', Yii::t('app', 'No puedes vincular una reserva que no te pertenece.'));
                        $valido = false;
                        $autorizado = false;
                    }
                }

                if ($autorizado && !$model->hasErrors('id_negocio')) {
                    if ($model->id_negocio === null) {
                        $model->id_negocio = $reserva->id_negocio;
                    } elseif ((int) $model->id_negocio !== (int) $reserva->id_negocio) {
                        $model->addError('id_negocio', Yii::t('app', 'El negocio no coincide con la reserva indicada.'));
                        $valido = false;
                    }
                }
            }
        }

        if (!$model->hasErrors('id_comentario') && $model->id_comentario !== null) {
            $comentario = Comentario::findOne((int) $model->id_comentario);
            if ($comentario !== null && !$model->hasErrors('id_negocio')) {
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

    protected function findModel(int $id_incidencia): Incidencia
    {
        $model = Incidencia::find()
            ->with(['usuarioOrigen', 'usuarioDestino', 'negocio', 'reserva', 'comentario'])
            ->where(['id_incidencia' => $id_incidencia])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario !== null && $usuario->esAdministrador();
        $esDestinatario = $usuario !== null
            && $model->id_usuario_destino !== null
            && (int) $model->id_usuario_destino === (int) $usuario->id_usuario;
        $esRemitente = $usuario !== null
            && $model->id_usuario_origen !== null
            && (int) $model->id_usuario_origen === (int) $usuario->id_usuario;

        if (!$esAdmin && !$esDestinatario && !$esRemitente) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para ver esta incidencia.'));
        }

        return $model;
    }
}