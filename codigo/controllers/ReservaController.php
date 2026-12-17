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
use app\models\ExcepcionCalendario;
use app\models\HorarioSemanal;
use yii\db\IntegrityException;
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
                            // Gestores (dueños del local) y administradores pueden confirmar, completar, no-show o editar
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
     * Alta de reserva con comprobación de coherencia, control de aforo y salto a pago
     */
    public function actionCreate($id_negocio = null, $id_servicio = null, $id_recurso = null)
    {
        $model = new Reserva();
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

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
            // Proteger campos de sistema y cliente frente a manipulación por POST
            if (!$esAdmin || empty($model->id_usuario)) {
                $model->id_usuario = (int) $usuario->id_usuario;
            }
            $model->codigo_localizador = $this->generarCodigoLocalizador();
            $model->registro_usuario = (int) $usuario->id_usuario;
            $model->recordatorio_enviado = 0;
            $model->fecha_cancelacion = null;
            $model->motivo_cancelacion = null;

            if (empty($model->num_plazas)) {
                $model->num_plazas = 1;
            }

            //Verificar que negocio, servicio y recurso existen, están activos y son coherentes
            $negocio = Negocio::findOne($model->id_negocio);
            if ($negocio === null || (!(int) $negocio->activo && !$esAdmin)) {
                $model->addError('id_negocio', Yii::t('app', 'El establecimiento seleccionado no está disponible.'));
                return $this->render('create', ['model' => $model]);
            }

            $servicio = Servicio::findOne($model->id_servicio);
            if ($servicio === null || (int) $servicio->id_negocio !== (int) $model->id_negocio || (!(int) $servicio->activo && !$esAdmin)) {
                $model->addError('id_servicio', Yii::t('app', 'El servicio seleccionado no está disponible en este establecimiento.'));
                return $this->render('create', ['model' => $model]);
            }

            $recurso = null;
            if (!empty($model->id_recurso)) {
                $recurso = Recurso::findOne($model->id_recurso);
                if ($recurso === null || (int) $recurso->id_negocio !== (int) $model->id_negocio || (!(int) $recurso->activo && !$esAdmin)) {
                    $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no está disponible en este establecimiento.'));
                    return $this->render('create', ['model' => $model]);
                }
                if ($recurso->getServicios()->exists() && !$recurso->getServicios()->where(['servicio.id_servicio' => $servicio->id_servicio])->exists()) {
                    $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no ofrece este servicio.'));
                    return $this->render('create', ['model' => $model]);
                }
            }

            //Normalizar fechas y calcular hora de fin
            $model->fecha_hora_inicio = $this->normalizarFechaHora($model->fecha_hora_inicio);
            $model->fecha_hora_fin = $this->normalizarFechaHora($model->fecha_hora_fin);

            if (!empty($model->fecha_hora_inicio) && empty($model->fecha_hora_fin)) {
                $model->fecha_hora_fin = $this->calcularFechaFin($model->fecha_hora_inicio, $servicio);
            }

            // Comprobar excepciones de calendario y horario semanal
            if (!$this->comprobarHorarioDisponible($model)) {
                return $this->render('create', ['model' => $model]);
            }

            // Comprobar aforo simultáneo disponible en ese recurso
            if ($recurso !== null && !$this->comprobarCapacidadRecurso($model, $recurso)) {
                return $this->render('create', ['model' => $model]);
            }

            //Estado inicial: 0 (Pendiente de pago) si requiere cobro, o 1 (Confirmada) si es gratuita
            $requierePago = ((!empty($servicio->requiere_fianza) && (float) $servicio->importe_fianza > 0) || (float) $servicio->precio > 0);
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
     * Cancelar una reserva (3 = usuario, 4 = negocio), reembolsar si procede y avisar a lista de espera
     */
    public function actionCancelar($id_reserva)
    {
        $model = $this->findModel($id_reserva);

        if (!in_array((int) $model->estado, [0, 1], true)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya no puede cancelarse.'));
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        $esCliente = ((int) $model->id_usuario === (int) Yii::$app->user->id);
        $estadoCancelacion = $esCliente ? 3 : 4; // 3 = Cancelada_Usuario, 4 = Cancelada_Negocio
        $motivo = trim((string) $this->request->post('motivo_cancelacion', ''));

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
        }

        return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
    }

    /**
     * Permite al gestor o administrador confirmar (1), completar (2), cancelar por negocio (4) o marcar no-show (5)
     */
    public function actionCambiarEstado($id_reserva, $estado)
    {
        $model = $this->findModel($id_reserva);
        $usuario = Yii::$app->user->identity;

        if (($model->negocio === null || (int) $model->negocio->id_usuario_gestor !== (int) $usuario->id_usuario) && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para cambiar el estado de esta reserva.'));
        }

        $nuevoEstado = (int) $estado;
        // Estados BD: 0=Pendiente, 1=Confirmada, 2=Completada, 3=Cancelada_Usuario, 4=Cancelada_Negocio, 5=No_Show
        if (!in_array($nuevoEstado, [1, 2, 4, 5], true)) {
            throw new ForbiddenHttpException(Yii::t('app', 'Estado de reserva no válido.'));
        }

        if ($nuevoEstado === 4) {
            if (!in_array((int) $model->estado, [0, 1], true)) {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Esta reserva ya no puede cancelarse.'));
                return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
            }

            $motivo = trim((string) $this->request->post('motivo_cancelacion', ''));
            $resultado = $this->procesarCancelacion($model, 4, $motivo);
            if ($resultado !== null) {
                $mensaje = Yii::t('app', 'Reserva cancelada por el establecimiento.');
                if ($resultado['reembolsos'] > 0) {
                    $mensaje .= ' ' . Yii::t('app', 'Se ha registrado el reembolso total del pago.');
                }
                Yii::$app->session->setFlash('info', $mensaje);
            }
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        if (!$usuario->esAdministrador() && !in_array((int) $model->estado, [0, 1], true)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No se puede modificar el estado de una reserva ya finalizada o cancelada.'));
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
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
        $espera->loadDefaultValues();
        $espera->id_usuario = (int) Yii::$app->user->id;

        if ($id_negocio !== null) {
            $espera->id_negocio = (int) $id_negocio;
        }
        if ($id_servicio !== null) {
            $espera->id_servicio = (int) $id_servicio;
        }

        if ($this->request->isPost && $espera->load($this->request->post())) {
            $espera->id_usuario = (int) Yii::$app->user->id;
            $espera->setEstadoToActiva();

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
        $esAdmin = $usuario->esAdministrador();

        if (($model->negocio === null || (int) $model->negocio->id_usuario_gestor !== (int) $usuario->id_usuario) && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para editar esta reserva.'));
        }

        // Guardar campos protegidos antes de cargar el POST
        $originales = [
            'codigo_localizador' => $model->codigo_localizador,
            'id_usuario' => $model->id_usuario,
            'id_negocio' => $model->id_negocio,
            'registro_usuario' => $model->registro_usuario,
            'recordatorio_enviado' => $model->recordatorio_enviado,
            'fecha_cancelacion' => $model->fecha_cancelacion,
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

            if (empty($model->num_plazas)) {
                $model->num_plazas = 1;
            }

            $servicio = Servicio::findOne($model->id_servicio);
            if ($servicio === null || (int) $servicio->id_negocio !== (int) $model->id_negocio) {
                $model->addError('id_servicio', Yii::t('app', 'El servicio seleccionado no pertenece a este establecimiento.'));
                return $this->render('update', ['model' => $model]);
            }

            if (!empty($model->fecha_hora_inicio) && empty($model->fecha_hora_fin)) {
                $model->fecha_hora_fin = $this->calcularFechaFin($model->fecha_hora_inicio, $servicio);
            }

            $recurso = null;
            if (!empty($model->id_recurso)) {
                $recurso = Recurso::findOne($model->id_recurso);
                if ($recurso === null || (int) $recurso->id_negocio !== (int) $model->id_negocio) {
                    $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no pertenece a este establecimiento.'));
                    return $this->render('update', ['model' => $model]);
                }
                if ($recurso->getServicios()->exists() && !$recurso->getServicios()->where(['servicio.id_servicio' => $servicio->id_servicio])->exists()) {
                    $model->addError('id_recurso', Yii::t('app', 'El recurso seleccionado no ofrece este servicio.'));
                    return $this->render('update', ['model' => $model]);
                }
            }

            if (in_array((int) $model->estado, [0, 1], true)) {
                if (!$this->comprobarHorarioDisponible($model)) {
                    return $this->render('update', ['model' => $model]);
                }
                if ($recurso !== null && !$this->comprobarCapacidadRecurso($model, $recurso, (int) $model->id_reserva)) {
                    return $this->render('update', ['model' => $model]);
                }
            }

            if (in_array((int) $model->estado, [3, 4], true) && empty($model->fecha_cancelacion)) {
                $model->fecha_cancelacion = date('Y-m-d H:i:s');
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Reserva actualizada correctamente.'));
                return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_reserva)
    {
        $model = $this->findModel($id_reserva);

        try {
            $model->delete();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Reserva eliminada correctamente.'));
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar la reserva porque tiene pagos asociados. Puedes cancelarla en su lugar.')
            );
            return $this->redirect(['view', 'id_reserva' => $model->id_reserva]);
        }

        return $this->redirect(['index']);
    }

    /**
     * Aplica la cancelación, reembolsa pagos si procede y notifica al siguiente en lista de espera
     */
    protected function procesarCancelacion(Reserva $model, $estadoCancelacion, $motivo = '')
    {
        $model->estado = (int) $estadoCancelacion;
        $model->fecha_cancelacion = date('Y-m-d H:i:s');
        if ($motivo !== '') {
            $model->motivo_cancelacion = mb_substr($motivo, 0, 255);
        }

        if (!$model->save(false, ['estado', 'fecha_cancelacion', 'motivo_cancelacion'])) {
            return null;
        }

        $margenHoras = $model->negocio !== null ? (int) $model->negocio->margen_cancelacion : 24;
        $dtInicio = \DateTime::createFromFormat('Y-m-d H:i:s', (string) $model->fecha_hora_inicio);
        $horasRestantes = $dtInicio !== false ? ($dtInicio->getTimestamp() - time()) / 3600 : 0;
        $dentroMargen = ((int) $estadoCancelacion === 4 || $horasRestantes >= $margenHoras);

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

        // Avisar al primero en lista de espera activa para la misma fecha y plazas disponibles
        $fechaReserva = substr((string) $model->fecha_hora_inicio, 0, 10);
        $enEspera = ListaEspera::find()
            ->where([
                'id_negocio' => $model->id_negocio,
                'id_servicio' => $model->id_servicio,
                'fecha_deseada' => $fechaReserva,
                'estado' => ListaEspera::ESTADO_ACTIVA,
            ])
            ->andWhere(['<=', 'num_plazas', (int) $model->num_plazas])
            ->orderBy(['fecha_alta' => SORT_ASC, 'id_lista_espera' => SORT_ASC])
            ->one();

        if ($enEspera !== null) {
            $aviso = new Incidencia();
            $aviso->clase = 'N'; // N = Notificación automática
            $aviso->texto = Yii::t('app', 'Se ha liberado una plaza para {negocio} el {fecha}.', [
                'negocio' => $model->negocio->nombre ?? '',
                'fecha' => $model->fecha_hora_inicio,
            ]);
            $aviso->id_usuario_origen = null;
            $aviso->id_usuario_destino = $enEspera->id_usuario;
            $aviso->id_negocio = $model->id_negocio;
            $aviso->id_reserva = $model->id_reserva;
            if ($aviso->save(false)) {
                $enEspera->setEstadoToNotificada();
                $enEspera->save(false, ['estado']);
            }
        }

        return [
            'reembolsos' => $reembolsos,
            'pagosSinReembolso' => $pagosSinReembolso,
            'margenHoras' => $margenHoras,
        ];
    }

    /**
     * Comprueba que la reserva respeta las excepciones de calendario y el horario semanal
     */
    protected function comprobarHorarioDisponible(Reserva $model)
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

        // 1. Excepción de calendario para la fecha (tiene prioridad sobre el horario semanal)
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

        // 2. Horario semanal (prioridad: horario propio del recurso; si no tiene, horario general del negocio)
        $dtInicio = \DateTime::createFromFormat('Y-m-d H:i:s', $model->fecha_hora_inicio);
        $diaSemana = (int) $dtInicio->format('N'); // 1=Lunes ... 7=Domingo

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

        // Si ni el negocio ni el recurso tienen horario configurado aún, no bloqueamos el alta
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

    protected function normalizarHora($valor)
    {
        $valor = trim((string) $valor);
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $valor)) {
            return $valor . ':00';
        }
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d):([0-5]\d)$/', $valor)) {
            return $valor;
        }
        return null;
    }


    /**
     * Comprueba que la suma de plazas reservadas solapadas no supera la capacidad del recurso
     */
    protected function comprobarCapacidadRecurso(Reserva $model, Recurso $recurso, $excluirId = null)
    {
        if (!$this->esFechaHoraValida($model->fecha_hora_inicio) || !$this->esFechaHoraValida($model->fecha_hora_fin)) {
            return true;
        }
        if ($model->fecha_hora_fin <= $model->fecha_hora_inicio) {
            return true;
        }

        $query = Reserva::find()
            ->where(['id_recurso' => $recurso->id_recurso])
            ->andWhere(['in', 'estado', [0, 1]])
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

    protected function generarCodigoLocalizador()
    {
        do {
            $codigo = 'RES-' . strtoupper(bin2hex(random_bytes(4))); // 12 caracteres (máx. 20 en BD)
        } while (Reserva::find()->where(['codigo_localizador' => $codigo])->exists());

        return $codigo;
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

    protected function esFechaHoraValida($valor)
    {
        if (empty($valor) || !is_string($valor)) {
            return false;
        }

        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $valor);
        $errors = \DateTime::getLastErrors();
        $sinErrores = ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));

        return $dt !== false && $sinErrores && $dt->format('Y-m-d H:i:s') === $valor;
    }

    protected function calcularFechaFin($fechaInicio, Servicio $servicio)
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

    protected function findModel($id_reserva)
    {
        $model = Reserva::findOne(['id_reserva' => $id_reserva]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La reserva solicitada no existe.'));
        }

        $userId = Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;

        $esCliente = ((int) $model->id_usuario === (int) $userId);
        $esGestor = ($model->negocio !== null && (int) $model->negocio->id_usuario_gestor === (int) $userId);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esCliente && !$esGestor && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a esta reserva.'));
        }

        return $model;
    }
}