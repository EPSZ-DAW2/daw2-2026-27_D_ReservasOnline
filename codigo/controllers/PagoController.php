<?php

namespace app\controllers;

use Yii;
use app\models\Pago;
use app\models\PagoSearch;
use app\models\Reserva;
use yii\db\IntegrityException;
use yii\web\Controller;
use yii\web\HttpException;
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
                            'matchCallback' => function () {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                        [
                            'actions' => ['update', 'delete'],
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

    public function actionView(int $id_pago)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_pago),
        ]);
    }

    public function actionCreate(?int $id_reserva = null)
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        $model = new Pago([
            'scenario' => $esAdmin ? Pago::SCENARIO_ADMIN : Pago::SCENARIO_DEFAULT,
        ]);
        $model->loadDefaultValues();

        $postPago = $this->request->post('Pago');
        $postReservaId = null;
        if (is_array($postPago) && isset($postPago['id_reserva'])) {
            $filtrado = filter_var($postPago['id_reserva'], FILTER_VALIDATE_INT);
            if ($filtrado !== false && $filtrado > 0) {
                $postReservaId = $filtrado;
            }
        }

        $targetReservaId = $id_reserva !== null ? $id_reserva : $postReservaId;
        $reserva = null;

        if ($targetReservaId !== null) {
            $reserva = Reserva::find()
                ->with('servicio')
                ->where(['id_reserva' => $targetReservaId])
                ->one();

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
            [$tipoCobro, $importe] = $this->calcularCobroReserva($reserva);
            $model->tipo_cobro = $tipoCobro;
            $model->importe = $importe;
        } elseif (!$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes indicar una reserva válida para realizar el pago.'));
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $tx = Yii::$app->db->beginTransaction();
            try {
                $reservaAConfirmar = null;

                if (!$esAdmin) {
                    $existe = Yii::$app->db->createCommand(
                        'SELECT id_reserva FROM {{%reserva}} WHERE id_reserva = :id FOR UPDATE',
                        [':id' => $reserva->id_reserva]
                    )->queryScalar();
                    if ($existe === false) {
                        $tx->rollBack();
                        throw new NotFoundHttpException(Yii::t('app', 'La reserva indicada no existe.'));
                    }

                    // Releer reserva y servicio bajo el bloqueo para evitar cobros duplicados o precios obsoletos
                    $reserva->refresh();
                    if (!$reserva->isEstadoPendiente()) {
                        $tx->rollBack();
                        Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya no está pendiente de pago.'));
                        return $this->redirect(['/reserva/view', 'id_reserva' => $reserva->id_reserva]);
                    }
                    if ($reserva->servicio === null) {
                        $tx->rollBack();
                        Yii::$app->session->setFlash('error', Yii::t('app', 'No se encontró el servicio asociado a la reserva.'));
                        return $this->redirect(['/reserva/view', 'id_reserva' => $reserva->id_reserva]);
                    }

                    [$tipoCobro, $importe] = $this->calcularCobroReserva($reserva);
                    $model->id_reserva = $reserva->id_reserva;
                    $model->tipo_cobro = $tipoCobro;
                    $model->importe = $importe;
                    $model->moneda = 'EUR';
                    $model->referencia_pasarela = $this->generarReferenciaPasarela();
                    $model->estado_pago = Pago::ESTADO_PAGO_PAGADO;
                    $reservaAConfirmar = $reserva;
                } else {
                    if (!is_array($model->referencia_pasarela) && trim((string) $model->referencia_pasarela) === '') {
                        $model->referencia_pasarela = $this->generarReferenciaPasarela();
                    }
                    if (!is_array($model->estado_pago) && trim((string) $model->estado_pago) === '') {
                        $model->estado_pago = Pago::ESTADO_PAGO_PAGADO;
                    }

                    $idReservaAdmin = filter_var($model->id_reserva, FILTER_VALIDATE_INT);
                    if ($idReservaAdmin !== false && $idReservaAdmin > 0) {
                        $existe = Yii::$app->db->createCommand(
                            'SELECT id_reserva FROM {{%reserva}} WHERE id_reserva = :id FOR UPDATE',
                            [':id' => $idReservaAdmin]
                        )->queryScalar();
                        if ($existe !== false) {
                            $reservaAConfirmar = Reserva::findOne($idReservaAdmin);
                        }
                    }
                }

                if (!$model->save()) {
                    $tx->rollBack();
                    return $this->render('create', ['model' => $model]);
                }

                $reservaConfirmada = false;
                if ($model->isEstadoPagoPagado() && $reservaAConfirmar !== null && $reservaAConfirmar->isEstadoPendiente()) {
                    $reservaAConfirmar->setEstadoToConfirmada();
                    if (!$reservaAConfirmar->save(false, ['estado'])) {
                        $tx->rollBack();
                        Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo confirmar la reserva asociada.'));
                        return $this->redirect(['/reserva/view', 'id_reserva' => $reservaAConfirmar->id_reserva]);
                    }
                    $reservaConfirmada = true;
                }

                $tx->commit();

                Yii::$app->session->setFlash(
                    'success',
                    $reservaConfirmada
                        ? Yii::t('app', 'Pago realizado y reserva confirmada.')
                        : Yii::t('app', 'Pago registrado correctamente.')
                );

                return $this->redirect(['view', 'id_pago' => $model->id_pago]);
            } catch (HttpException $e) {
                if ($tx->isActive) {
                    $tx->rollBack();
                }
                throw $e;
            } catch (\Throwable $e) {
                if ($tx->isActive) {
                    $tx->rollBack();
                }
                Yii::error($e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', Yii::t('app', 'Ocurrió un error al procesar el pago.'));
                return $this->redirect(
                    $reserva !== null ? ['/reserva/view', 'id_reserva' => $reserva->id_reserva] : ['index']
                );
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionReembolsar(int $id_pago, int $parcial = 0)
    {
        $model = $this->findModel($id_pago);
        $usuario = Yii::$app->user->identity;
        $permisos = $this->obtenerPermisosPago($model, (int) $usuario->id_usuario);

        // Un gestor solo puede reembolsar pagos de sus negocios, nunca sus reservas/entradas personales
        if (!$usuario->esAdministrador() && !$permisos['gestor']) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para reembolsar este pago.'));
        }

        if (!$model->isEstadoPagoPagado()) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Solo se pueden reembolsar pagos ya cobrados.'));
            return $this->redirect(['view', 'id_pago' => $model->id_pago]);
        }

        $nuevoEstado = $parcial
            ? Pago::ESTADO_PAGO_REEMBOLSADO_PARCIAL
            : Pago::ESTADO_PAGO_REEMBOLSADO_TOTAL;

        $actualizadas = Pago::updateAll(
            ['estado_pago' => $nuevoEstado],
            [
                'id_pago' => $model->id_pago,
                'estado_pago' => Pago::ESTADO_PAGO_PAGADO,
            ]
        );

        if ($actualizadas === 1) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Reembolso registrado correctamente.'));
        } else {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Este pago ya fue reembolsado o cambió de estado.'));
        }

        return $this->redirect(['view', 'id_pago' => $model->id_pago]);
    }

    public function actionUpdate(int $id_pago)
    {
        $model = $this->findModel($id_pago);
        $model->scenario = Pago::SCENARIO_ADMIN;

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Pago actualizado correctamente.'));
            return $this->redirect(['view', 'id_pago' => $model->id_pago]);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_pago)
    {
        $model = $this->findModel($id_pago);

        try {
            if ($model->delete() !== false) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Pago eliminado correctamente.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el pago.'));
                return $this->redirect(['view', 'id_pago' => $model->id_pago]);
            }
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se puede eliminar el pago porque tiene registros asociados.'));
            return $this->redirect(['view', 'id_pago' => $model->id_pago]);
        }

        return $this->redirect(['index']);
    }

    protected function calcularCobroReserva(Reserva $reserva): array
    {
        $servicio = $reserva->servicio;
        if ($servicio === null) {
            return [Pago::TIPO_COBRO_TOTAL, 0.0];
        }

        if (!empty($servicio->requiere_fianza) && (float) $servicio->importe_fianza > 0) {
            return [Pago::TIPO_COBRO_FIANZA, round((float) $servicio->importe_fianza, 2)];
        }

        return [Pago::TIPO_COBRO_TOTAL, round((float) $servicio->precio * (int) $reserva->num_plazas, 2)];
    }

    protected function generarReferenciaPasarela(): string
    {
        return 'PAY-' . strtoupper(bin2hex(random_bytes(5)));
    }

    protected function obtenerPermisosPago(Pago $model, int $userId): array
    {
        $esCliente = false;
        $esGestor = false;

        if ($model->reserva !== null) {
            if ((int) $model->reserva->id_usuario === $userId) {
                $esCliente = true;
            }
            if ($model->reserva->negocio !== null && (int) $model->reserva->negocio->id_usuario_gestor === $userId) {
                $esGestor = true;
            }
        } elseif ($model->id_reserva === null) {
            foreach ($model->asistenteEventos as $asistente) {
                if ((int) $asistente->id_usuario === $userId) {
                    $esCliente = true;
                }
                if (
                    $asistente->evento !== null
                    && $asistente->evento->negocio !== null
                    && (int) $asistente->evento->negocio->id_usuario_gestor === $userId
                ) {
                    $esGestor = true;
                }
            }
        }

        return ['cliente' => $esCliente, 'gestor' => $esGestor];
    }

    protected function findModel(int $id_pago): Pago
    {
        $model = Pago::find()
            ->with(['reserva.negocio', 'asistenteEventos.evento.negocio'])
            ->where(['id_pago' => $id_pago])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario !== null && $usuario->esAdministrador();
        $permisos = $usuario !== null
            ? $this->obtenerPermisosPago($model, (int) $usuario->id_usuario)
            : ['cliente' => false, 'gestor' => false];

        if (!$esAdmin && !$permisos['cliente'] && !$permisos['gestor']) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este pago.'));
        }

        return $model;
    }
}