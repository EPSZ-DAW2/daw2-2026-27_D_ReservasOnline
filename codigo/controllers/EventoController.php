<?php

namespace app\controllers;

use Yii;
use app\models\Evento;
use app\models\EventoSearch;
use app\models\AsistenteEvento;
use app\models\Negocio;
use app\models\Pago;
use app\models\Incidencia;
use app\models\Configuracion;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class EventoController extends Controller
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
                            'actions' => ['index', 'view'],
                            'allow' => true,
                            'roles' => ['?', '@'],
                        ],
                        [
                            'actions' => ['inscribirse', 'denunciar', 'entrada'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            'actions' => ['create', 'update', 'delete', 'validar-qr'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function () {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'inscribirse' => ['POST'],
                        'denunciar' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new EventoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView(int $id_evento)
    {
        $model = $this->findModel($id_evento);

        return $this->render('view', [
            'model' => $model,
            'plazasDisponibles' => $model->getPlazasDisponibles(),
        ]);
    }

    public function actionCreate(?int $id_negocio = null)
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        $model = new Evento([
            'scenario' => $esAdmin ? Evento::SCENARIO_ADMIN : Evento::SCENARIO_DEFAULT,
        ]);
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post())) {
            if (!$esAdmin && is_numeric($model->id_negocio)) {
                $negocio = Negocio::findOne((int) $model->id_negocio);
                if ($negocio !== null && (int) $negocio->id_usuario_gestor !== (int) $usuario->id_usuario) {
                    throw new ForbiddenHttpException(Yii::t('app', 'No puedes asociar un evento a un negocio que no es tuyo.'));
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Evento creado correctamente.'));
                return $this->redirect(['view', 'id_evento' => $model->id_evento]);
            }
        } elseif ($id_negocio !== null) {
            $negocio = Negocio::findOne($id_negocio);
            if ($negocio !== null && !$esAdmin && (int) $negocio->id_usuario_gestor !== (int) $usuario->id_usuario) {
                throw new ForbiddenHttpException(Yii::t('app', 'No puedes asociar un evento a un negocio que no es tuyo.'));
            }
            if ($negocio !== null) {
                $model->id_negocio = $negocio->id_negocio;
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id_evento)
    {
        $model = $this->findModel($id_evento);
        $this->verificarPropietario($model);

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();
        $negocioOriginal = (int) $model->id_negocio;

        $model->scenario = $esAdmin ? Evento::SCENARIO_ADMIN : Evento::SCENARIO_DEFAULT;

        if ($this->request->isPost && $model->load($this->request->post())) {
            if (!$esAdmin && is_numeric($model->id_negocio) && (int) $model->id_negocio !== $negocioOriginal) {
                $nuevoNegocio = Negocio::findOne((int) $model->id_negocio);
                if ($nuevoNegocio !== null && (int) $nuevoNegocio->id_usuario_gestor !== (int) $usuario->id_usuario) {
                    throw new ForbiddenHttpException(Yii::t('app', 'No puedes mover este evento a un negocio que no es tuyo.'));
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Evento actualizado correctamente.'));
                return $this->redirect(['view', 'id_evento' => $model->id_evento]);
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_evento)
    {
        $model = $this->findModel($id_evento);
        $this->verificarPropietario($model);

        if ($model->delete() !== false) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Evento eliminado.'));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el evento.'));
        }

        return $this->redirect(['index']);
    }

    public function actionInscribirse(int $id_evento)
    {
        $evento = $this->findModel($id_evento);

        $numEntradas = filter_var($this->request->post('num_entradas', 1), FILTER_VALIDATE_INT);
        if ($numEntradas === false || $numEntradas < 1) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Debes solicitar al menos una entrada.'));
            return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
        }

        if (($motivo = $this->validarInscripcionEvento($evento)) !== null) {
            Yii::$app->session->setFlash('warning', $motivo);
            return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $existe = Yii::$app->db->createCommand(
                'SELECT id_evento FROM {{%evento}} WHERE id_evento = :id FOR UPDATE',
                [':id' => $evento->id_evento]
            )->queryScalar();
            if ($existe === false) {
                $transaction->rollBack();
                throw new NotFoundHttpException(Yii::t('app', 'El evento solicitado no existe.'));
            }

            // Releer datos actualizados bajo el bloqueo para evitar carreras en estado, precio o aforo
            $evento->refresh();
            if (($motivo = $this->validarInscripcionEvento($evento)) !== null) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('warning', $motivo);
                return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
            }

            if (($evento->getEntradasVendidas() + $numEntradas) > (int) $evento->aforo_total) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('app', 'No quedan suficientes plazas disponibles para este evento.'));
                return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
            }

            $asistente = new AsistenteEvento([
                'id_evento' => $evento->id_evento,
                'id_usuario' => (int) Yii::$app->user->id,
                'num_entradas' => $numEntradas,
                'codigo_entrada_qr' => AsistenteEvento::generarCodigoQr((int) $evento->id_evento),
            ]);
            $asistente->loadDefaultValues();

            $total = round((float) $evento->precio_entrada * $numEntradas, 2);
            if ($total > 0) {
                $metodoPago = $this->request->post('metodo_pago', Pago::METODO_PAGO_TARJETA);
                if (!is_string($metodoPago) || !array_key_exists($metodoPago, Pago::optsMetodoPago())) {
                    $metodoPago = Pago::METODO_PAGO_TARJETA;
                }

                $pago = new Pago([
                    'id_reserva' => null,
                    'metodo_pago' => $metodoPago,
                    'tipo_cobro' => Pago::TIPO_COBRO_TOTAL,
                    'importe' => $total,
                    'moneda' => 'EUR',
                    'referencia_pasarela' => 'EVT-PAY-' . strtoupper(bin2hex(random_bytes(5))),
                    'estado_pago' => Pago::ESTADO_PAGO_PAGADO,
                ]);

                if (!$pago->save()) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar el pago de la inscripción.'));
                    return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
                }

                $asistente->id_pago = $pago->id_pago;
            }

            if (!$asistente->save()) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo procesar la inscripción.'));
                return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
            }

            $transaction->commit();
            Yii::$app->session->setFlash('success', Yii::t('app', 'Inscripción completada. Tu código QR es: {qr}', [
                'qr' => $asistente->codigo_entrada_qr,
            ]));
        } catch (HttpException $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'Ocurrió un error al procesar la inscripción.'));
        }

        return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
    }

    /**
     * GET solo muestra la entrada; la confirmación de asistencia se ejecuta únicamente por POST.
     * (Si la vista actual tiene enlaces GET que esperan confirmar directo, cámbialos a botón POST).
     */
    public function actionValidarQr()
    {
        $rawCodigo = $this->request->isPost
            ? $this->request->post('codigo_entrada_qr', '')
            : $this->request->get('codigo', '');
        $codigo = is_string($rawCodigo) ? trim($rawCodigo) : '';
        $entrada = null;

        if ($codigo !== '') {
            $entrada = AsistenteEvento::find()
                ->with(['evento.negocio', 'usuario', 'pago'])
                ->where(['codigo_entrada_qr' => $codigo])
                ->one();

            if ($entrada === null || $entrada->evento === null) {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Código QR no válido o inexistente.'));
                $entrada = null;
            } else {
                $this->verificarPropietario($entrada->evento);

                if ($this->request->isPost) {
                    $actualizadas = AsistenteEvento::updateAll(
                        ['asistencia_confirmada' => AsistenteEvento::ASISTENCIA_CONFIRMADA],
                        [
                            'id_asistente_evento' => $entrada->id_asistente_evento,
                            'asistencia_confirmada' => AsistenteEvento::ASISTENCIA_NO_CONFIRMADA,
                        ]
                    );

                    if ($actualizadas === 1) {
                        $entrada->asistencia_confirmada = AsistenteEvento::ASISTENCIA_CONFIRMADA;
                        Yii::$app->session->setFlash('success', Yii::t('app', 'Entrada válida ({n} plazas). Asistencia confirmada.', [
                            'n' => (int) $entrada->num_entradas,
                        ]));
                    } else {
                        $entrada->refresh();
                        Yii::$app->session->setFlash('warning', Yii::t('app', 'ATENCIÓN: Esta entrada ya fue validada anteriormente.'));
                    }
                } elseif ($entrada->isAsistenciaConfirmada()) {
                    Yii::$app->session->setFlash('warning', Yii::t('app', 'ATENCIÓN: Esta entrada ya fue validada anteriormente.'));
                }
            }
        }

        return $this->render('validar-qr', [
            'codigo' => $codigo,
            'entrada' => $entrada,
        ]);
    }

    public function actionDenunciar(int $id_evento)
    {
        $model = $this->findModel($id_evento);
        $userId = (int) Yii::$app->user->id;
        $esAdmin = Yii::$app->user->identity->esAdministrador();
        $esGestor = $model->negocio !== null && (int) $model->negocio->id_usuario_gestor === $userId;

        if ($esGestor) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes denunciar un evento de tu propio establecimiento.'));
            return $this->redirect(['view', 'id_evento' => $model->id_evento]);
        }

        $marcador = '[EVENTO #' . (int) $model->id_evento . ']';
        $tx = Yii::$app->db->beginTransaction();

        try {
            $existe = Yii::$app->db->createCommand(
                'SELECT id_evento FROM {{%evento}} WHERE id_evento = :id FOR UPDATE',
                [':id' => $model->id_evento]
            )->queryScalar();
            if ($existe === false) {
                $tx->rollBack();
                throw new NotFoundHttpException(Yii::t('app', 'El evento solicitado no existe.'));
            }

            $model->refresh();
            if (!$model->isActivo()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('info', Yii::t('app', 'Este evento ya está desactivado y pendiente de revisión.'));
                return $this->redirect(($esAdmin || $esGestor) ? ['view', 'id_evento' => $model->id_evento] : ['index']);
            }

            $baseQuery = Incidencia::find()
                ->where([
                    'clase' => Incidencia::CLASE_DENUNCIA,
                    'id_negocio' => $model->id_negocio,
                    'id_comentario' => null,
                    'id_reserva' => null,
                    'fecha_aceptacion_moderador' => null,
                ])
                ->andWhere(['like', 'texto', $marcador . '%', false]);

            if ((clone $baseQuery)->andWhere(['id_usuario_origen' => $userId])->exists()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes una denuncia pendiente sobre este evento.'));
                return $this->redirect(['view', 'id_evento' => $model->id_evento]);
            }

            $denuncia = new Incidencia([
                'clase' => Incidencia::CLASE_DENUNCIA,
                'texto' => $marcador . ' ' . Yii::t('app', 'Denuncia sobre el evento "{titulo}".', [
                    'titulo' => $model->titulo,
                ]),
                'id_usuario_origen' => $userId,
                'id_usuario_destino' => null,
                'id_negocio' => $model->id_negocio,
            ]);

            if (!$denuncia->save()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la denuncia.'));
                return $this->redirect(['view', 'id_evento' => $model->id_evento]);
            }

            $numDenuncias = (int) $baseQuery->count();
            $umbral = Configuracion::getInt('numero_denuncias_bloqueo', 5);
            if ($umbral <= 0) {
                $umbral = 5;
            }

            if ($numDenuncias >= $umbral) {
                $model->desactivar();
                if (!$model->save(false, ['activo'])) {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar el estado del evento.'));
                    return $this->redirect(['view', 'id_evento' => $model->id_evento]);
                }

                $bloqueo = new Incidencia([
                    'clase' => Incidencia::CLASE_BLOQUEO,
                    'texto' => $marcador . ' ' . Yii::t('app', 'Evento "{titulo}" desactivado automáticamente al alcanzar {n} denuncias.', [
                        'titulo' => $model->titulo,
                        'n' => $numDenuncias,
                    ]),
                    'id_usuario_origen' => null,
                    'id_usuario_destino' => null,
                    'id_negocio' => $model->id_negocio,
                ]);
                if (!$bloqueo->save()) {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar el aviso de bloqueo.'));
                    return $this->redirect(['view', 'id_evento' => $model->id_evento]);
                }
            }

            $tx->commit();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada.'));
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
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la denuncia.'));
        }

        if (!$model->isActivo() && !$esAdmin && !$esGestor) {
            return $this->redirect(['index']);
        }

        return $this->redirect(['view', 'id_evento' => $model->id_evento]);
    }

    public function actionEntrada(int $id_asistente_evento)
    {
        $entrada = AsistenteEvento::find()
            ->with(['evento.negocio', 'usuario', 'pago'])
            ->where(['id_asistente_evento' => $id_asistente_evento])
            ->one();

        if ($entrada === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La entrada solicitada no existe.'));
        }

        $evento = $entrada->evento;
        if ($evento === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El evento asociado a esta entrada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();
        $esAsistente = (int) $entrada->id_usuario === (int) $usuario->id_usuario;
        $esGestor = $evento->negocio !== null && (int) $evento->negocio->id_usuario_gestor === (int) $usuario->id_usuario;

        if (!$esAsistente && !$esGestor && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para ver esta entrada.'));
        }

        return $this->render('entrada', [
            'entrada' => $entrada,
            'evento' => $evento,
            'asistente' => $entrada->usuario,
            'pago' => $entrada->pago,
        ]);
    }

    protected function validarInscripcionEvento(Evento $evento): ?string
    {
        $negocioActivo = Negocio::find()
            ->where(['id_negocio' => $evento->id_negocio, 'activo' => 1])
            ->exists();

        if (!$evento->isActivo() || !$negocioActivo) {
            return Yii::t('app', 'Este evento no admite inscripciones actualmente.');
        }

        $dtFin = \DateTime::createFromFormat('Y-m-d H:i:s', (string) $evento->fecha_fin);
        if ($dtFin !== false && $dtFin->getTimestamp() < time()) {
            return Yii::t('app', 'Este evento ya ha finalizado.');
        }

        return null;
    }

    protected function verificarPropietario(Evento $model): void
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes iniciar sesión.'));
        }
        $esGestor = $model->negocio !== null && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
        if (!$esGestor && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para gestionar este evento.'));
        }
    }

    protected function findModel(int $id_evento): Evento
    {
        $model = Evento::find()
            ->with('negocio')
            ->where(['id_evento' => $id_evento])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El evento solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario !== null && $usuario->esAdministrador();
        $esGestor = $usuario !== null && $model->negocio !== null && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
        $negocioActivo = $model->negocio !== null && (int) $model->negocio->activo === 1;

        if ((!$model->isActivo() || !$negocioActivo) && !$esAdmin && !$esGestor) {
            throw new NotFoundHttpException(Yii::t('app', 'Este evento no está disponible públicamente.'));
        }

        return $model;
    }
}