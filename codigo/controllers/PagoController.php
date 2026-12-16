<?php

namespace app\controllers;

use Yii;
use app\models\Pago;
use app\models\PagoSearch;
use app\models\Reserva;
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
                            // Clientes, gestores, patrocinadores y administradores pueden ver y pagar
                            'actions' => ['index', 'view', 'create'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo gestores y administradores pueden emitir reembolsos
                            'actions' => ['reembolsar'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                        [
                            // Solo el administrador puede editar o borrar pagos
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

        if ($id_reserva !== null) {
            $reserva = Reserva::findOne($id_reserva);
            if ($reserva === null) {
                throw new NotFoundHttpException(Yii::t('app', 'La reserva indicada no existe.'));
            }

            if ($reserva->id_usuario !== Yii::$app->user->id && !$usuario->esAdministrador()) {
                throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para pagar esta reserva.'));
            }

            $model->id_reserva = $reserva->id_reserva;
            $servicio = $reserva->servicio;
            if ($servicio !== null) {
                if ($servicio->importe_fianza > 0) {
                    $model->tipo_cobro = 'Fianza';
                    $model->importe = $servicio->importe_fianza;
                } else {
                    $model->tipo_cobro = 'Total';
                    $model->importe = $servicio->precio * $reserva->num_plazas;
                }
            }
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                if (empty($model->referencia_pasarela)) {
                    $model->referencia_pasarela = 'PAY-' . strtoupper(uniqid());
                }
                if (empty($model->estado_pago)) {
                    $model->estado_pago = 'Pagado';
                }

                if ($model->save()) {
                    if ($model->estado_pago === 'Pagado' && $model->reserva !== null) {
                        $model->reserva->estado = 1; // 1 = Confirmada
                        $model->reserva->save(false, ['estado']);
                    }

                    Yii::$app->session->setFlash('success', Yii::t('app', 'Pago realizado y reserva confirmada.'));
                    return $this->redirect(['view', 'id_pago' => $model->id_pago]);
                }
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

        if ($model->estado_pago !== 'Pagado') {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Solo se pueden reembolsar pagos ya cobrados.'));
            return $this->redirect(['view', 'id_pago' => $model->id_pago]);
        }

        $model->estado_pago = $parcial ? 'Reembolsado_Parcial' : 'Reembolsado_Total';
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

        $userId = Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;

        $esCliente = ($model->reserva !== null && $model->reserva->id_usuario === $userId);
        $esGestor = ($model->reserva !== null && $model->reserva->negocio !== null && $model->reserva->negocio->id_usuario_gestor === $userId);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esCliente && !$esGestor && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este pago.'));
        }

        return $model;
    }
}