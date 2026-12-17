<?php

namespace app\controllers;

use Yii;
use app\models\Pago;
use app\models\PagoSearch;
use app\models\Reserva;
use app\models\Evento;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class PagoController extends Controller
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
                            'actions' => ['index', 'view', 'create'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            'actions' => ['reembolsar'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                        [
                            'actions' => ['update', 'delete'],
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
                        'reembolsar' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new PagoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id_pago)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_pago),
        ]);
    }

    public function actionCreate($id_reserva = null)
    {
        $model = new Pago();
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        $postPago = $this->request->post('Pago', []);
        $targetReservaId = $id_reserva !== null ? (int) $id_reserva : (!empty($postPago['id_reserva']) ? (int) $postPago['id_reserva'] : null);

        $reserva = null;
        $tipoCobro = Pago::TIPO_COBRO_TOTAL;
        $importe = 0.0;

        if ($targetReservaId !== null) {
            $reserva = Reserva::findOne($targetReservaId);
            if ($reserva === null) {
                throw new NotFoundHttpException(Yii::t('app', 'La reserva indicada no existe.'));
            }

            if ((int) $reserva->id_usuario !== (int) $usuario->id_usuario && !$esAdmin) {
                throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para pagar esta reserva.'));
            }

            if (!$esAdmin && !$reserva->isEstadoPendiente()) {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva no está pendiente de pago.'));
                return $this->redirect(['/reserva/view', 'id_reserva' => $reserva->id_reserva]);
            }

            $model->id_reserva = $reserva->id_reserva;
            $servicio = $reserva->servicio;
            if ($servicio !== null) {
                if (!empty($servicio->requiere_fianza) && (float) $servicio->importe_fianza > 0) {
                    $tipoCobro = Pago::TIPO_COBRO_FIANZA;
                    $importe = (float) $servicio->importe_fianza;
                } else {
                    $tipoCobro = Pago::TIPO_COBRO_TOTAL;
                    $importe = (float) $servicio->precio * (int) $reserva->num_plazas;
                }
            }
            $model->tipo_cobro = $tipoCobro;
            $model->importe = $importe;
        } elseif (!$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes indicar una reserva válida para realizar el pago.'));
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Impedir manipulación de importe, tipo, reserva o estado en el POST
            if (!$esAdmin && $reserva !== null) {
                $model->id_reserva = $reserva->id_reserva;
                $model->tipo_cobro = $tipoCobro;
                $model->importe = $importe;
                $model->moneda = 'EUR';
                $model->referencia_pasarela = 'PAY-' . strtoupper(uniqid());
                $model->estado_pago = Pago::ESTADO_PAGO_PAGADO;
            } else {
                if (empty($model->referencia_pasarela)) {
                    $model->referencia_pasarela = 'PAY-' . strtoupper(uniqid());
                }
                if (empty($model->estado_pago)) {
                    $model->estado_pago = Pago::ESTADO_PAGO_PAGADO;
                }
            }

            if ($model->save()) {
                if ($model->isEstadoPagoPagado() && $model->reserva !== null && $model->reserva->isEstadoPendiente()) {
                    $model->reserva->setEstadoToConfirmada();
                    $model->reserva->save(false, ['estado']);
                }

                Yii::$app->session->setFlash('success', Yii::t('app', 'Pago realizado y reserva confirmada.'));
                return $this->redirect(['view', 'id_pago' => $model->id_pago]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionReembolsar($id_pago, $parcial = 0)
    {
        $model = $this->findModel($id_pago);

        if (!$model->isEstadoPagoPagado()) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Solo se pueden reembolsar pagos ya cobrados.'));
            return $this->redirect(['view', 'id_pago' => $model->id_pago]);
        }

        if ($parcial) {
            $model->setEstadoPagoToReembolsadoParcial();
        } else {
            $model->setEstadoPagoToReembolsadoTotal();
        }

        if ($model->save(false, ['estado_pago'])) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Reembolso registrado correctamente.'));
        }

        return $this->redirect(['view', 'id_pago' => $model->id_pago]);
    }

    public function actionUpdate($id_pago)
    {
        $model = $this->findModel($id_pago);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_pago' => $model->id_pago]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_pago)
    {
        $this->findModel($id_pago)->delete();

        return $this->redirect(['index']);
    }

    protected function findModel($id_pago)
    {
        $model = Pago::findOne(['id_pago' => $id_pago]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $userId = (int) Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;

        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esCliente = ($model->reserva !== null && (int) $model->reserva->id_usuario === $userId);
        $esGestor = (
            $model->reserva !== null
            && $model->reserva->negocio !== null
            && (int) $model->reserva->negocio->id_usuario_gestor === $userId
        );

        // Si el pago corresponde a una entrada de evento (id_reserva = NULL)
        if (!$esAdmin && !$esCliente && !$esGestor && $model->id_reserva === null) {
            foreach ($model->asistenteEventos as $asistente) {
                if ((int) $asistente->id_usuario === $userId) {
                    $esCliente = true;
                    break;
                }
                $evento = Evento::findOne($asistente->id_evento);
                if ($evento !== null && $evento->negocio !== null && (int) $evento->negocio->id_usuario_gestor === $userId) {
                    $esGestor = true;
                    break;
                }
            }
        }

        if (!$esCliente && !$esGestor && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este pago.'));
        }

        return $model;
    }
}