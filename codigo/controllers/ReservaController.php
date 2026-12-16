<?php

namespace app\controllers;

use Yii;
use app\models\Reserva;
use app\models\ReservaSearch;
use app\models\Servicio;
use app\models\Recurso;
use app\models\ListaEspera;
use app\models\Incidencia;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class ReservaController extends Controller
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
                            // Usuarios autenticados (@) pueden ver, crear, cancelar y apuntarse a lista de espera
                            'actions' => ['index', 'view', 'create', 'cancelar', 'apuntarse-espera'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Gestores (dueños del local) y administradores pueden confirmar, completar o editar
                            'actions' => ['update', 'cambiar-estado'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                        [
                            // Solo el administrador puede eliminar físicamente una reserva
                            'actions' => ['delete'],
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
                        'cancelar' => ['POST'],
                        'cambiar-estado' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new ReservaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id_reserva)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_reserva),
        ]);
    }

    /**
     * Alta de reserva con comprobación de coherencia, control de solapamientos y salto a pago
     */
    public function actionCreate($id_negocio = null, $id_servicio = null, $id_recurso = null)
    {
        $model = new Reserva();
        $usuario = Yii::$app->user->identity;

        // Precargar parámetros si vienen desde la ficha del negocio o servicio
        if ($id_negocio !== null) {
            $model->id_negocio = (int) $id_negocio;
        }
        if ($id_servicio !== null) {
            $model->id_servicio = (int) $id_servicio;
        }
        if ($id_recurso !== null) {
            $model->id_recurso = (int) $id_recurso;
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Forzar el usuario cliente (salvo que un administrador cree la reserva para otro)
            if (!$usuario->esAdministrador() || empty($model->id_usuario)) {
                $model->id_usuario = $usuario->id_usuario;
            }

            // 1. Verificar que servicio y recurso pertenecen al negocio seleccionado
            $servicio = Servicio::findOne($model->id_servicio);
            if ($servicio === null || (int)$servicio->id_negocio !== (int)$model->id_negocio) {
                throw new ForbiddenHttpException(Yii::t('app', 'El servicio seleccionado no pertenece a este establecimiento.'));
            }

            if (!empty($model->id_recurso)) {
                $recurso = Recurso::findOne($model->id_recurso);
                if ($recurso === null || (int)$recurso->id_negocio !== (int)$model->id_negocio) {
                    throw new ForbiddenHttpException(Yii::t('app', 'El recurso seleccionado no pertenece a este establecimiento.'));
                }
            }

            // 2. Calcular hora de fin según la duración del servicio si no viene informada
            if (!empty($model->fecha_hora_inicio) && empty($model->fecha_hora_fin)) {
                $duracion = !empty($servicio->duracion_minutos) ? (int) $servicio->duracion_minutos : 60;
                $model->fecha_hora_fin = date('Y-m-d H:i:s', strtotime($model->fecha_hora_inicio . " +{$duracion} minutes"));
            }

            // 3. Comprobar que no hay solapamiento horario en ese mismo recurso
            if (!empty($model->id_recurso) && !empty($model->fecha_hora_inicio) && !empty($model->fecha_hora_fin)) {
                $solapada = Reserva::find()
                    ->where(['id_recurso' => $model->id_recurso])
                    ->andWhere(['in', 'estado', [0, 1]]) // 0 = Pendiente, 1 = Confirmada
                    ->andWhere(['<', 'fecha_hora_inicio', $model->fecha_hora_fin])
                    ->andWhere(['>', 'fecha_hora_fin', $model->fecha_hora_inicio])
                    ->exists();

                if ($solapada) {
                    $model->addError('fecha_hora_inicio', Yii::t('app', 'Este recurso ya está reservado en la franja horaria elegida.'));
                    return $this->render('create', ['model' => $model]);
                }
            }

            // 4. Determinar estado inicial: 0 (Pendiente de pago) si requiere cobro, o 1 (Confirmada) si es gratuita
            $requierePago = ($servicio->importe_fianza > 0 || $servicio->precio > 0);
            $model->estado = $requierePago ? 0 : 1;

            if ($model->save()) {
                if ($requierePago) {
                    Yii::$app->session->setFlash('info', Yii::t('app', 'Reserva registrada. Completa el pago para confirmarla.'));
                    return $this->redirect(['/pago/create', 'id_reserva' => $model->id_reserva]);
                }

                Yii::$app->session->setFlash('success', Yii::t('app', 'Reserva confirmada correctamente.'));
                return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Cancelar una reserva (estado = 3) y notificar al siguiente en lista de espera
     */
    public function actionCancelar($id_reserva)
    {
        $model = $this->findModel($id_reserva);

        if (!in_array((int)$model->estado, [0, 1])) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya no puede cancelarse.'));
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        $model->estado = 3; // 3 = Cancelada
        if ($model->save(false, ['estado'])) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'La reserva ha sido cancelada.'));

            // Comprobar si hay usuarios esperando plaza para ese negocio y servicio
            $enEspera = ListaEspera::find()
                ->where([
                    'id_negocio' => $model->id_negocio,
                    'id_servicio' => $model->id_servicio,
                ])
                ->orderBy(['id_lista_espera' => SORT_ASC])
                ->one();

            if ($enEspera !== null) {
                $aviso = new Incidencia();
                $aviso->clase = 'N'; // N = Notificación automática
                $aviso->texto = Yii::t('app', 'Se ha liberado una plaza para {negocio} el {fecha}.', [
                    'negocio' => $model->negocio->nombre ?? '',
                    'fecha' => $model->fecha_hora_inicio,
                ]);
                $aviso->id_usuario_destino = $enEspera->id_usuario;
                $aviso->id_negocio = $model->id_negocio;
                $aviso->save(false);
            }
        }

        return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
    }

    /**
     * Permite al gestor o administrador confirmar (1), completar (2) o marcar no-show (4)
     */
    public function actionCambiarEstado($id_reserva, $estado)
    {
        $model = $this->findModel($id_reserva);
        $usuario = Yii::$app->user->identity;

        // Solo el dueño del establecimiento o un administrador pueden cambiar el estado operativo
        if ($model->negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para cambiar el estado de esta reserva.'));
        }

        $nuevoEstado = (int) $estado;
        if (!in_array($nuevoEstado, [1, 2, 3, 4])) {
            throw new ForbiddenHttpException(Yii::t('app', 'Estado de reserva no válido.'));
        }

        $model->estado = $nuevoEstado;
        if ($model->save(false, ['estado'])) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Estado de la reserva actualizado.'));
        }

        return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
    }

    /**
     * Apuntar al usuario autenticado en la lista de espera cuando no hay huecos
     */
    public function actionApuntarseEspera($id_negocio = null, $id_servicio = null)
    {
        $espera = new ListaEspera();
        $espera->id_usuario = Yii::$app->user->id;
        if ($id_negocio !== null) {
            $espera->id_negocio = (int) $id_negocio;
        }
        if ($id_servicio !== null) {
            $espera->id_servicio = (int) $id_servicio;
        }

        if ($this->request->isPost && $espera->load($this->request->post())) {
            $espera->id_usuario = Yii::$app->user->id;
            if ($espera->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Te has apuntado correctamente a la lista de espera.'));
                return $this->redirect(['/negocio/view', 'id_negocio' => $espera->id_negocio]);
            }
        }

        return $this->render('apuntarse-espera', [
            'model' => $espera,
        ]);
    }

    public function actionUpdate($id_reserva)
    {
        $model = $this->findModel($id_reserva);
        $usuario = Yii::$app->user->identity;

        if ($model->negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para editar esta reserva.'));
        }

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_reserva)
    {
        $this->findModel($id_reserva)->delete();

        return $this->redirect(['index']);
    }

    protected function findModel($id_reserva)
    {
        $model = Reserva::findOne(['id_reserva' => $id_reserva]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La reserva solicitada no existe.'));
        }

        $userId = Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;

        $esCliente = ((int)$model->id_usuario === (int)$userId);
        $esGestor = ($model->negocio !== null && (int)$model->negocio->id_usuario_gestor === (int)$userId);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esCliente && !$esGestor && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a esta reserva.'));
        }

        return $model;
    }
}