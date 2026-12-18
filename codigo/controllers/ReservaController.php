<?php

namespace app\controllers;

use Yii;
use app\models\Reserva;
use app\models\ReservaSearch;
use app\models\Negocio;
use app\models\Servicio;
use app\models\Recurso;
use app\models\Pago;
use app\models\ListaEspera;
use app\models\Incidencia;
use app\models\Evento;
use app\models\ExcepcionCalendario;
use app\models\HorarioSemanal;
use yii\db\IntegrityException;
use yii\web\Controller;
use yii\web\HttpException;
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
                            'actions' => ['index', 'view', 'create', 'cancelar', 'apuntarse-espera', 'justificante'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            'actions' => ['update', 'cambiar-estado'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function () {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                        [
                            'actions' => ['delete'],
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

    public function actionView(int $id_reserva)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_reserva),
        ]);
    }

    public function actionCreate(?int $id_negocio = null, ?int $id_servicio = null, ?int $id_recurso = null)
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        $model = new Reserva([
            'scenario' => $esAdmin ? Reserva::SCENARIO_ADMIN : Reserva::SCENARIO_DEFAULT,
        ]);
        $model->loadDefaultValues();

        if ($id_negocio !== null) {
            $model->id_negocio = $id_negocio;
        }
        if ($id_servicio !== null) {
            $model->id_servicio = $id_servicio;
        }
        if ($id_recurso !== null) {
            $model->id_recurso = $id_recurso;
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            if (!$esAdmin || $model->id_usuario === null || (is_string($model->id_usuario) && trim($model->id_usuario) === '')) {
                $model->id_usuario = (int) $usuario->id_usuario;
            }
            $model->codigo_localizador = $this->generarCodigoLocalizador();
            $model->registro_usuario = (int) $usuario->id_usuario;
            $model->recordatorio_enviado = 0;
            $model->fecha_cancelacion = null;
            $model->motivo_cancelacion = null;

            if ($model->num_plazas === null || (is_string($model->num_plazas) && trim($model->num_plazas) === '')) {
                $model->num_plazas = 1;
            }

            $idNegocio = $this->normalizarIdEntero($model->id_negocio);
            $idServicio = $this->normalizarIdEntero($model->id_servicio);
            $idRecurso = $this->normalizarIdEntero($model->id_recurso);

            $negocio = $idNegocio !== null ? Negocio::findOne($idNegocio) : null;
            $servicio = $idServicio !== null ? Servicio::findOne($idServicio) : null;
            $recurso = $idRecurso !== null ? Recurso::findOne($idRecurso) : null;

            $model->fecha_hora_inicio = $this->normalizarFechaHora($model->fecha_hora_inicio);
            $model->fecha_hora_fin = $this->normalizarFechaHora($model->fecha_hora_fin);

            if ($servicio !== null && (int) $servicio->id_negocio === $idNegocio && !empty($model->fecha_hora_inicio) && empty($model->fecha_hora_fin)) {
                $model->fecha_hora_fin = $this->calcularFechaFin($model->fecha_hora_inicio, $servicio);
            }

            $requierePago = $servicio !== null && (
                (!empty($servicio->requiere_fianza) && (float) $servicio->importe_fianza > 0)
                || (float) $servicio->precio > 0
            );
            $model->estado = $requierePago ? Reserva::ESTADO_PENDIENTE : Reserva::ESTADO_CONFIRMADA;

            $model->validate();

            if (!$model->hasErrors('id_negocio') && $negocio !== null && !(int) $negocio->activo && !$esAdmin) {
                $model->addError('id_negocio', Yii::t('app', 'El establecimiento seleccionado no está disponible.'));
            }
            if (!$model->hasErrors('id_servicio') && $servicio !== null && !(int) $servicio->activo && !$esAdmin) {
                $model->addError('id_servicio', Yii::t('app', 'El servicio seleccionado no está disponible en este establecimiento.'));
            }
            if (!$model->hasErrors('id_recurso') && $recurso !== null && !(int) $recurso->activo && !$esAdmin) {
                $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no está disponible en este establecimiento.'));
            }
            if (
                !$esAdmin
                && !$model->hasErrors('fecha_hora_inicio')
                && $this->esFechaHoraValida($model->fecha_hora_inicio)
                && $model->fecha_hora_inicio < date('Y-m-d H:i:s')
            ) {
                $model->addError('fecha_hora_inicio', Yii::t('app', 'La fecha de inicio no puede ser anterior al momento actual.'));
            }

            if (!$model->hasErrors()) {
                $this->comprobarHorarioDisponible($model);
            }

            if (!$model->hasErrors()) {
                $tx = Yii::$app->db->beginTransaction();
                try {
                    if ($recurso !== null) {
                        $existe = Yii::$app->db->createCommand(
                            'SELECT id_recurso FROM {{%recurso}} WHERE id_recurso = :id FOR UPDATE',
                            [':id' => (int) $recurso->id_recurso]
                        )->queryScalar();
                        if ($existe === false) {
                            $tx->rollBack();
                            $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no existe.'));
                            return $this->render('create', ['model' => $model]);
                        }
                        $recurso->refresh();
                        if (!(int) $recurso->activo && !$esAdmin) {
                            $tx->rollBack();
                            $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no está disponible en este establecimiento.'));
                            return $this->render('create', ['model' => $model]);
                        }
                        if (!$this->comprobarCapacidadRecurso($model, $recurso)) {
                            $tx->rollBack();
                            return $this->render('create', ['model' => $model]);
                        }
                    }

                    if (!$model->save(false)) {
                        $tx->rollBack();
                        Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la reserva.'));
                        return $this->render('create', ['model' => $model]);
                    }

                    $tx->commit();

                    if ($requierePago) {
                        Yii::$app->session->setFlash('info', Yii::t('app', 'Reserva registrada. Completa el pago para confirmarla.'));
                        return $this->redirect(['/pago/create', 'id_reserva' => $model->id_reserva]);
                    }

                    Yii::$app->session->setFlash('success', Yii::t('app', 'Reserva confirmada correctamente.'));
                    return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
                } catch (HttpException $e) {
                    if ($tx->isActive) {
                        $tx->rollBack();
                    }
                    throw $e;
                } catch (IntegrityException $e) {
                    if ($tx->isActive) {
                        $tx->rollBack();
                    }
                    Yii::error($e->getMessage(), __METHOD__);
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo guardar la reserva por un conflicto de datos. Inténtalo de nuevo.'));
                } catch (\Throwable $e) {
                    if ($tx->isActive) {
                        $tx->rollBack();
                    }
                    Yii::error($e->getMessage(), __METHOD__);
                    Yii::$app->session->setFlash('error', Yii::t('app', 'Ocurrió un error al crear la reserva.'));
                }
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionCancelar(int $id_reserva)
    {
        $model = $this->findModel($id_reserva);

        if (!in_array((int) $model->estado, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya no puede cancelarse.'));
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        $esCliente = ((int) $model->id_usuario === (int) Yii::$app->user->id);
        $estadoCancelacion = $esCliente ? Reserva::ESTADO_CANCELADA_USUARIO : Reserva::ESTADO_CANCELADA_NEGOCIO;
        $rawMotivo = $this->request->post('motivo_cancelacion', '');
        $motivo = is_string($rawMotivo) ? trim($rawMotivo) : '';

        $resultado = $this->procesarCancelacion($model, $estadoCancelacion, $motivo);
        if ($resultado !== null) {
            $mensaje = Yii::t('app', 'La reserva ha sido cancelada.');
            if ($resultado['reembolsos'] > 0) {
                $mensaje .= ' ' . Yii::t('app', 'Se ha registrado el reembolso total del pago.');
            } elseif ($resultado['pagosSinReembolso'] > 0) {
                $mensaje .= ' ' . Yii::t('app', 'Al cancelar con menos de {h} horas de antelación, no corresponde reembolso automático.', [
                    'h' => $resultado['margenHoras'],
                ]);
            }
            Yii::$app->session->setFlash('info', $mensaje);
        } else {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya fue cancelada o no pudo procesarse la cancelación.'));
        }

        return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
    }

    public function actionCambiarEstado(int $id_reserva, int $estado)
    {
        $model = $this->findModel($id_reserva);
        $usuario = Yii::$app->user->identity;

        if (($model->negocio === null || (int) $model->negocio->id_usuario_gestor !== (int) $usuario->id_usuario) && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para cambiar el estado de esta reserva.'));
        }

        if (!in_array($estado, [
            Reserva::ESTADO_CONFIRMADA,
            Reserva::ESTADO_COMPLETADA,
            Reserva::ESTADO_CANCELADA_NEGOCIO,
            Reserva::ESTADO_NO_SHOW,
        ], true)) {
            throw new ForbiddenHttpException(Yii::t('app', 'Estado de reserva no válido.'));
        }

        if ($estado === Reserva::ESTADO_CANCELADA_NEGOCIO) {
            if (!in_array((int) $model->estado, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true)) {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya no puede cancelarse.'));
                return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
            }

            $rawMotivo = $this->request->post('motivo_cancelacion', '');
            $motivo = is_string($rawMotivo) ? trim($rawMotivo) : '';
            $resultado = $this->procesarCancelacion($model, Reserva::ESTADO_CANCELADA_NEGOCIO, $motivo);
            if ($resultado !== null) {
                $mensaje = Yii::t('app', 'Reserva cancelada por el establecimiento.');
                if ($resultado['reembolsos'] > 0) {
                    $mensaje .= ' ' . Yii::t('app', 'Se ha registrado el reembolso total del pago.');
                }
                Yii::$app->session->setFlash('info', $mensaje);
            } else {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya fue cancelada o no pudo procesarse la cancelación.'));
            }
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        if (!$usuario->esAdministrador() && !in_array((int) $model->estado, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No se puede modificar el estado de una reserva ya finalizada o cancelada.'));
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        $model->estado = $estado;
        if ($model->save(false, ['estado'])) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Estado de la reserva actualizado.'));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar el estado de la reserva.'));
        }

        return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
    }

    public function actionApuntarseEspera(?int $id_negocio = null, ?int $id_servicio = null)
    {
        $espera = new ListaEspera();
        $espera->loadDefaultValues();
        $espera->id_usuario = (int) Yii::$app->user->id;

        if ($id_negocio !== null) {
            $espera->id_negocio = $id_negocio;
        }
        if ($id_servicio !== null) {
            $espera->id_servicio = $id_servicio;
        }

        if ($this->request->isPost && $espera->load($this->request->post())) {
            $espera->id_usuario = (int) Yii::$app->user->id;
            $espera->setEstadoToActiva();

            $espera->validate();
            $idNegocio = $this->normalizarIdEntero($espera->id_negocio);
            $idServicio = $this->normalizarIdEntero($espera->id_servicio);

            if (!$espera->hasErrors('id_negocio') && $idNegocio !== null) {
                $negocio = Negocio::findOne($idNegocio);
                if ($negocio !== null && !(int) $negocio->activo) {
                    $espera->addError('id_negocio', Yii::t('app', 'El establecimiento seleccionado no está disponible.'));
                }
            }
            if (!$espera->hasErrors('id_servicio') && $idServicio !== null) {
                $servicio = Servicio::findOne($idServicio);
                if ($servicio !== null && !(int) $servicio->activo) {
                    $espera->addError('id_servicio', Yii::t('app', 'El servicio seleccionado no está disponible.'));
                }
            }

            if (!$espera->hasErrors() && $espera->save(false)) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Te has apuntado correctamente a la lista de espera.'));
                return $this->redirect(['/negocio/view', 'id_negocio' => $espera->id_negocio]);
            }
        }

        return $this->render('apuntarse-espera', ['model' => $espera]);
    }

    public function actionUpdate(int $id_reserva)
    {
        $model = $this->findModel($id_reserva);
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        if (($model->negocio === null || (int) $model->negocio->id_usuario_gestor !== (int) $usuario->id_usuario) && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para editar esta reserva.'));
        }

        $model->scenario = $esAdmin ? Reserva::SCENARIO_ADMIN : Reserva::SCENARIO_DEFAULT;

        $originales = [
            'codigo_localizador' => $model->codigo_localizador,
            'id_usuario' => $model->id_usuario,
            'id_negocio' => $model->id_negocio,
            'registro_usuario' => $model->registro_usuario,
            'recordatorio_enviado' => $model->recordatorio_enviado,
            'fecha_cancelacion' => $model->fecha_cancelacion,
            'estado' => (int) $model->estado,
        ];

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->codigo_localizador = $originales['codigo_localizador'];
            $model->registro_usuario = $originales['registro_usuario'];
            if (!$esAdmin) {
                $model->id_usuario = $originales['id_usuario'];
                $model->id_negocio = $originales['id_negocio'];
                $model->recordatorio_enviado = $originales['recordatorio_enviado'];
                $model->fecha_cancelacion = $originales['fecha_cancelacion'];
            }

            $model->fecha_hora_inicio = $this->normalizarFechaHora($model->fecha_hora_inicio);
            $model->fecha_hora_fin = $this->normalizarFechaHora($model->fecha_hora_fin);
            if (!empty($model->fecha_cancelacion)) {
                $model->fecha_cancelacion = $this->normalizarFechaHora($model->fecha_cancelacion);
            }

            if ($model->num_plazas === null || (is_string($model->num_plazas) && trim($model->num_plazas) === '')) {
                $model->num_plazas = 1;
            }

            $idNegocio = $this->normalizarIdEntero($model->id_negocio);
            $idServicio = $this->normalizarIdEntero($model->id_servicio);
            $idRecurso = $this->normalizarIdEntero($model->id_recurso);

            $servicio = $idServicio !== null ? Servicio::findOne($idServicio) : null;
            $recurso = $idRecurso !== null ? Recurso::findOne($idRecurso) : null;

            if ($servicio !== null && (int) $servicio->id_negocio === $idNegocio && !empty($model->fecha_hora_inicio) && empty($model->fecha_hora_fin)) {
                $model->fecha_hora_fin = $this->calcularFechaFin($model->fecha_hora_inicio, $servicio);
            }

            if (
                in_array((int) $model->estado, [Reserva::ESTADO_CANCELADA_USUARIO, Reserva::ESTADO_CANCELADA_NEGOCIO], true)
                && empty($model->fecha_cancelacion)
            ) {
                $model->fecha_cancelacion = date('Y-m-d H:i:s');
            }

            $model->validate();

            if (
                $esAdmin
                && in_array($originales['estado'], [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true)
                && in_array((int) $model->estado, [Reserva::ESTADO_CANCELADA_USUARIO, Reserva::ESTADO_CANCELADA_NEGOCIO], true)
            ) {
                $model->addError('estado', Yii::t('app', 'Para cancelar una reserva activa utiliza la acción Cancelar (reembolso y lista de espera).'));
            }

            $esActiva = in_array((int) $model->estado, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true);
            if (!$model->hasErrors() && $esActiva) {
                $this->comprobarHorarioDisponible($model);
            }

            if (!$model->hasErrors()) {
                $tx = Yii::$app->db->beginTransaction();
                try {
                    if ($esActiva && $recurso !== null) {
                        $existe = Yii::$app->db->createCommand(
                            'SELECT id_recurso FROM {{%recurso}} WHERE id_recurso = :id FOR UPDATE',
                            [':id' => (int) $recurso->id_recurso]
                        )->queryScalar();
                        if ($existe === false) {
                            $tx->rollBack();
                            $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no existe.'));
                            return $this->render('update', ['model' => $model]);
                        }
                        $recurso->refresh();
                        if (!$this->comprobarCapacidadRecurso($model, $recurso, (int) $model->id_reserva)) {
                            $tx->rollBack();
                            return $this->render('update', ['model' => $model]);
                        }
                    }

                    if (!$model->save(false)) {
                        $tx->rollBack();
                        Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar la reserva.'));
                        return $this->render('update', ['model' => $model]);
                    }

                    $tx->commit();
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Reserva actualizada correctamente.'));
                    return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
                } catch (\Throwable $e) {
                    if ($tx->isActive) {
                        $tx->rollBack();
                    }
                    Yii::error($e->getMessage(), __METHOD__);
                    Yii::$app->session->setFlash('error', Yii::t('app', 'Ocurrió un error al actualizar la reserva.'));
                }
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_reserva)
    {
        $model = $this->findModel($id_reserva);

        try {
            if ($model->delete() !== false) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Reserva eliminada correctamente.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar la reserva.'));
                return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
            }
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar la reserva porque tiene pagos u otros registros asociados. Puedes cancelarla en su lugar.')
            );
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        return $this->redirect(['index']);
    }

    public function actionJustificante(int $id_reserva)
    {
        $model = $this->findModel($id_reserva);

        $pagos = Pago::find()
            ->where(['id_reserva' => $model->id_reserva])
            ->orderBy(['fecha_hora' => SORT_DESC])
            ->all();

        $this->layout = false;

        return $this->render('justificante', [
            'model' => $model,
            'pagos' => $pagos,
        ]);
    }

    protected function procesarCancelacion(Reserva $model, int $estadoCancelacion, string $motivo = ''): ?array
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $existe = Yii::$app->db->createCommand(
                'SELECT id_reserva FROM {{%reserva}} WHERE id_reserva = :id FOR UPDATE',
                [':id' => (int) $model->id_reserva]
            )->queryScalar();
            if ($existe === false) {
                $tx->rollBack();
                return null;
            }

            $model->refresh();
            if (!in_array((int) $model->estado, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true)) {
                $tx->rollBack();
                return null;
            }

            $model->estado = $estadoCancelacion;
            $model->fecha_cancelacion = date('Y-m-d H:i:s');
            if ($motivo !== '') {
                $model->motivo_cancelacion = mb_substr($motivo, 0, 255);
            }

            if (!$model->save(false, ['estado', 'fecha_cancelacion', 'motivo_cancelacion'])) {
                $tx->rollBack();
                return null;
            }

            $margenHoras = $model->negocio !== null ? (int) $model->negocio->margen_cancelacion : 24;
            $dtInicio = \DateTime::createFromFormat('Y-m-d H:i:s', (string) $model->fecha_hora_inicio);
            $horasRestantes = $dtInicio !== false ? ($dtInicio->getTimestamp() - time()) / 3600 : -1;
            $dentroMargen = ($estadoCancelacion === Reserva::ESTADO_CANCELADA_NEGOCIO || $horasRestantes >= $margenHoras);

            $reembolsos = 0;
            $pagosSinReembolso = 0;
            if ($dentroMargen) {
                $reembolsos = Pago::updateAll(
                    ['estado_pago' => Pago::ESTADO_PAGO_REEMBOLSADO_TOTAL],
                    [
                        'id_reserva' => $model->id_reserva,
                        'estado_pago' => Pago::ESTADO_PAGO_PAGADO,
                    ]
                );
            } else {
                $pagosSinReembolso = (int) Pago::find()
                    ->where([
                        'id_reserva' => $model->id_reserva,
                        'estado_pago' => Pago::ESTADO_PAGO_PAGADO,
                    ])
                    ->count();
            }

            $fechaReserva = substr((string) $model->fecha_hora_inicio, 0, 10);
            $enEsperaId = Yii::$app->db->createCommand(
                'SELECT id_lista_espera FROM {{%lista_espera}}
                 WHERE id_negocio = :negocio AND id_servicio = :servicio
                   AND fecha_deseada = :fecha AND estado = :estado AND num_plazas <= :plazas
                 ORDER BY fecha_alta ASC, id_lista_espera ASC
                 LIMIT 1 FOR UPDATE',
                [
                    ':negocio' => (int) $model->id_negocio,
                    ':servicio' => (int) $model->id_servicio,
                    ':fecha' => $fechaReserva,
                    ':estado' => ListaEspera::ESTADO_ACTIVA,
                    ':plazas' => (int) $model->num_plazas,
                ]
            )->queryScalar();

            if ($enEsperaId !== false) {
                $enEspera = ListaEspera::findOne((int) $enEsperaId);
                if ($enEspera !== null) {
                    $aviso = new Incidencia();
                    $aviso->clase = Incidencia::CLASE_NOTIFICACION;
                    $aviso->fecha_hora = date('Y-m-d H:i:s');
                    $aviso->texto = Yii::t('app', 'Se ha liberado una plaza para {negocio} el {fecha}.', [
                        'negocio' => $model->negocio->nombre ?? '',
                        'fecha' => $model->fecha_hora_inicio,
                    ]);
                    $aviso->id_usuario_origen = null;
                    $aviso->id_usuario_destino = $enEspera->id_usuario;
                    $aviso->id_negocio = $model->id_negocio;
                    $aviso->id_reserva = $model->id_reserva;

                    if ($aviso->save()) {
                        $enEspera->setEstadoToNotificada();
                        $enEspera->save(false, ['estado']);
                    } else {
                        Yii::error('No se pudo crear el aviso de lista de espera: ' . json_encode($aviso->getErrors()), __METHOD__);
                    }
                }
            }

            $tx->commit();

            return [
                'reembolsos' => $reembolsos,
                'pagosSinReembolso' => $pagosSinReembolso,
                'margenHoras' => $margenHoras,
            ];
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            return null;
        }
    }

    protected function comprobarHorarioDisponible(Reserva $model): bool
    {
        if (empty($model->id_negocio) || !$this->esFechaHoraValida($model->fecha_hora_inicio) || !$this->esFechaHoraValida($model->fecha_hora_fin)) {
            return true;
        }
        if ($model->fecha_hora_fin <= $model->fecha_hora_inicio) {
            return true;
        }

        $fechaInicio = substr($model->fecha_hora_inicio, 0, 10);
        $fechaFin = substr($model->fecha_hora_fin, 0, 10);
        $horaInicio = substr($model->fecha_hora_inicio, 11, 8);
        $horaFin = substr($model->fecha_hora_fin, 11, 8);

        $excepcion = ExcepcionCalendario::findOne([
            'id_negocio' => (int) $model->id_negocio,
            'fecha' => $fechaInicio,
        ]);

        if ($excepcion !== null) {
            if ((int) $excepcion->cerrado === 1) {
                $motivo = trim((string) $excepcion->motivo);
                $mensaje = $motivo !== ''
                    ? Yii::t('app', 'El establecimiento permanece cerrado el {fecha} ({motivo}).', [
                        'fecha' => $fechaInicio,
                        'motivo' => $motivo,
                    ])
                    : Yii::t('app', 'El establecimiento permanece cerrado el {fecha}.', [
                        'fecha' => $fechaInicio,
                    ]);
                $model->addError('fecha_hora_inicio', $mensaje);
                return false;
            }

            $apertura = $this->normalizarHora($excepcion->hora_apertura_especial);
            $cierre = $this->normalizarHora($excepcion->hora_cierre_especial);
            if ($apertura !== null && $cierre !== null) {
                if ($fechaInicio !== $fechaFin || $horaInicio < $apertura || $horaFin > $cierre) {
                    $model->addError(
                        'fecha_hora_inicio',
                        Yii::t('app', 'El establecimiento tiene horario especial el {fecha} ({inicio} - {fin}).', [
                            'fecha' => $fechaInicio,
                            'inicio' => substr($apertura, 0, 5),
                            'fin' => substr($cierre, 0, 5),
                        ])
                    );
                    return false;
                }
                return true;
            }
        }

        $dtInicio = \DateTime::createFromFormat('Y-m-d H:i:s', $model->fecha_hora_inicio);
        $diaSemana = (int) $dtInicio->format('N');

        $horarios = [];
        $tieneHorarioConfigurado = false;

        if (!empty($model->id_recurso)) {
            $tieneHorarioRecurso = HorarioSemanal::find()
                ->where([
                    'id_negocio' => (int) $model->id_negocio,
                    'id_recurso' => (int) $model->id_recurso,
                ])
                ->exists();

            if ($tieneHorarioRecurso) {
                $tieneHorarioConfigurado = true;
                $horarios = HorarioSemanal::find()
                    ->where([
                        'id_negocio' => (int) $model->id_negocio,
                        'id_recurso' => (int) $model->id_recurso,
                        'dia_semana' => $diaSemana,
                    ])
                    ->orderBy(['hora_apertura' => SORT_ASC])
                    ->all();
            }
        }

        if (!$tieneHorarioConfigurado) {
            $tieneHorarioNegocio = HorarioSemanal::find()
                ->where([
                    'id_negocio' => (int) $model->id_negocio,
                    'id_recurso' => null,
                ])
                ->exists();

            if ($tieneHorarioNegocio) {
                $tieneHorarioConfigurado = true;
                $horarios = HorarioSemanal::find()
                    ->where([
                        'id_negocio' => (int) $model->id_negocio,
                        'id_recurso' => null,
                        'dia_semana' => $diaSemana,
                    ])
                    ->orderBy(['hora_apertura' => SORT_ASC])
                    ->all();
            }
        }

        if (!$tieneHorarioConfigurado) {
            return true;
        }

        $nombreDia = mb_strtolower(HorarioSemanal::optsDiaSemana()[$diaSemana] ?? (string) $diaSemana);

        if (empty($horarios)) {
            $model->addError(
                'fecha_hora_inicio',
                Yii::t('app', 'No hay horario de apertura disponible el {dia}.', ['dia' => $nombreDia])
            );
            return false;
        }

        if ($fechaInicio !== $fechaFin) {
            $model->addError(
                'fecha_hora_fin',
                Yii::t('app', 'La reserva debe comenzar y finalizar dentro del mismo día y horario de apertura.')
            );
            return false;
        }

        $franjasTexto = [];
        foreach ($horarios as $horario) {
            $apertura = $this->normalizarHora($horario->hora_apertura);
            $cierre = $this->normalizarHora($horario->hora_cierre);
            if ($apertura === null || $cierre === null) {
                continue;
            }
            $franjasTexto[] = substr($apertura, 0, 5) . ' - ' . substr($cierre, 0, 5);
            if ($horaInicio >= $apertura && $horaFin <= $cierre) {
                return true;
            }
        }

        if (empty($franjasTexto)) {
            return true;
        }

        $model->addError(
            'fecha_hora_inicio',
            Yii::t('app', 'La franja elegida está fuera del horario disponible el {dia} ({franjas}).', [
                'dia' => $nombreDia,
                'franjas' => implode(', ', $franjasTexto),
            ])
        );
        return false;
    }

    protected function comprobarCapacidadRecurso(Reserva $model, Recurso $recurso, ?int $excluirId = null): bool
    {
        if (!$this->esFechaHoraValida($model->fecha_hora_inicio) || !$this->esFechaHoraValida($model->fecha_hora_fin)) {
            return true;
        }
        if ($model->fecha_hora_fin <= $model->fecha_hora_inicio) {
            return true;
        }

        $query = Reserva::find()
            ->where(['id_recurso' => $recurso->id_recurso])
            ->andWhere(['in', 'estado', [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA]])
            ->andWhere(['<', 'fecha_hora_inicio', $model->fecha_hora_fin])
            ->andWhere(['>', 'fecha_hora_fin', $model->fecha_hora_inicio]);

        if ($excluirId !== null) {
            $query->andWhere(['!=', 'id_reserva', $excluirId]);
        }

        $plazasOcupadas = (int) $query->sum('num_plazas');
        $plazasSolicitadas = max(1, (int) $model->num_plazas);

        if ($plazasOcupadas + $plazasSolicitadas > (int) $recurso->capacidad) {
            $disponibles = max(0, (int) $recurso->capacidad - $plazasOcupadas);
            $model->addError(
                'num_plazas',
                Yii::t('app', 'No hay suficientes plazas disponibles en esa franja horaria (disponibles: {n}).', ['n' => $disponibles])
            );
            return false;
        }

        return true;
    }

    protected function normalizarIdEntero($valor): ?int
    {
        if (is_array($valor) || $valor === null || $valor === '') {
            return null;
        }
        $filtrado = filter_var($valor, FILTER_VALIDATE_INT);
        return ($filtrado !== false && $filtrado > 0) ? $filtrado : null;
    }

    protected function normalizarHora($valor): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        $normalizada = HorarioSemanal::normalizarHora($valor);
        if (!is_string($normalizada) || !preg_match('/^([01]\d|2[0-3]):([0-5]\d):([0-5]\d)\z/', $normalizada)) {
            return null;
        }
        return $normalizada;
    }

    protected function generarCodigoLocalizador(): string
    {
        do {
            $codigo = 'RES-' . strtoupper(bin2hex(random_bytes(4)));
        } while (Reserva::find()->where(['codigo_localizador' => $codigo])->exists());

        return $codigo;
    }

    protected function normalizarFechaHora($valor)
    {
        if (!is_string($valor)) {
            return $valor;
        }
        $limpio = trim($valor);
        return $limpio === '' ? null : Evento::normalizarFechaHora($limpio);
    }

    protected function esFechaHoraValida($valor): bool
    {
        if (empty($valor) || !is_string($valor)) {
            return false;
        }

        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $valor);
        $errors = \DateTime::getLastErrors();
        $sinErrores = ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));

        return $dt !== false && $sinErrores && $dt->format('Y-m-d H:i:s') === $valor;
    }

    protected function calcularFechaFin($fechaInicio, Servicio $servicio): ?string
    {
        if (!$this->esFechaHoraValida($fechaInicio)) {
            return null;
        }

        $dtInicio = \DateTime::createFromFormat('Y-m-d H:i:s', $fechaInicio);
        $duracion = !empty($servicio->duracion_minutos) ? (int) $servicio->duracion_minutos : 60;
        $dtFin = clone $dtInicio;
        $dtFin->modify("+{$duracion} minutes");

        return $dtFin->format('Y-m-d H:i:s');
    }

    protected function findModel(int $id_reserva): Reserva
    {
        $model = Reserva::find()
            ->with(['negocio', 'servicio', 'recurso', 'usuario'])
            ->where(['id_reserva' => $id_reserva])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La reserva solicitada no existe.'));
        }

        $userId = (int) Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;

        $esCliente = ((int) $model->id_usuario === $userId);
        $esGestor = ($model->negocio !== null && (int) $model->negocio->id_usuario_gestor === $userId);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esCliente && !$esGestor && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a esta reserva.'));
        }

        return $model;
    }
}