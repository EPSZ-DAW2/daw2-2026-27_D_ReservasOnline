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
use yii\helpers\Inflector;
use yii\web\Controller;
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
                            // Invitados (?) y logueados (@) pueden explorar eventos públicos
                            'actions' => ['index', 'view'],
                            'allow' => true,
                            'roles' => ['?', '@'],
                        ],
                        [
                            // Cualquier usuario autenticado puede inscribirse/sacar entrada o denunciar
                            'actions' => ['inscribirse', 'denunciar'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo gestores y administradores gestionan eventos y validan entradas QR
                            'actions' => ['create', 'update', 'delete', 'validar-qr'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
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

    public function actionView($id_evento)
    {
        $model = $this->findModel($id_evento);

        // Calcular plazas ya ocupadas para mostrar disponibilidad en la vista
        $entradasVendidas = (int) AsistenteEvento::find()
            ->where(['id_evento' => $model->id_evento])
            ->sum('num_entradas');

        $plazasDisponibles = max(0, (int) $model->aforo_total - $entradasVendidas);

        return $this->render('view', [
            'model' => $model,
            'plazasDisponibles' => $plazasDisponibles,
        ]);
    }

    public function actionCreate($id_negocio = null)
    {
        $model = new Evento();
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Evento']) && is_array($post['Evento'])) {
                unset($post['Evento']['id_evento']);
                if (!$esAdmin) {
                    unset($post['Evento']['activo']);
                }
            }

            if ($model->load($post)) {
                if (!$esAdmin) {
                    $model->activo = Evento::ACTIVO;
                }

                // Comprobar que el negocio pertenece al gestor (id_negocio es NOT NULL en evento)
                if (!$esAdmin && !empty($model->id_negocio)) {
                    $negocio = Negocio::findOne((int) $model->id_negocio);
                    if ($negocio === null) {
                        $model->addError('id_negocio', Yii::t('app', 'El establecimiento seleccionado no existe.'));
                        return $this->render('create', ['model' => $model]);
                    }
                    if ((int) $negocio->id_usuario_gestor !== (int) $usuario->id_usuario) {
                        throw new ForbiddenHttpException(Yii::t('app', 'No puedes asociar un evento a un negocio que no es tuyo.'));
                    }
                }

                $model->fecha_inicio = $this->normalizarFechaHora($model->fecha_inicio);
                $model->fecha_fin = $this->normalizarFechaHora($model->fecha_fin);

                if (empty($model->slug) && trim((string) $model->titulo) !== '') {
                    $model->slug = $this->generarSlugUnico($model->titulo);
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Evento creado correctamente.'));
                    return $this->redirect(['view', 'id_evento' => $model->id_evento]);
                }
            }
        } else {
            $model->loadDefaultValues();
            if ($id_negocio !== null) {
                $negocio = Negocio::findOne((int) $id_negocio);
                if ($negocio !== null && !$esAdmin && (int) $negocio->id_usuario_gestor !== (int) $usuario->id_usuario) {
                    throw new ForbiddenHttpException(Yii::t('app', 'No puedes asociar un evento a un negocio que no es tuyo.'));
                }
                if ($negocio !== null) {
                    $model->id_negocio = $negocio->id_negocio;
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_evento)
    {
        $model = $this->findModel($id_evento);
        $this->verificarPropietario($model);
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        $negocioOriginal = (int) $model->id_negocio;
        $activoOriginal = (int) $model->activo;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Evento']) && is_array($post['Evento'])) {
                unset($post['Evento']['id_evento']);
                if (!$esAdmin) {
                    unset($post['Evento']['activo']);
                }
            }

            if ($model->load($post)) {
                // Evitar que un gestor levante una desactivación realizada por moderación o admin
                if (!$esAdmin) {
                    $model->activo = $activoOriginal;

                    if (!empty($model->id_negocio) && (int) $model->id_negocio !== $negocioOriginal) {
                        $nuevoNegocio = Negocio::findOne((int) $model->id_negocio);
                        if ($nuevoNegocio === null) {
                            $model->addError('id_negocio', Yii::t('app', 'El establecimiento seleccionado no existe.'));
                            return $this->render('update', ['model' => $model]);
                        }
                        if ((int) $nuevoNegocio->id_usuario_gestor !== (int) $usuario->id_usuario) {
                            throw new ForbiddenHttpException(Yii::t('app', 'No puedes mover este evento a un negocio que no es tuyo.'));
                        }
                    }
                }

                $model->fecha_inicio = $this->normalizarFechaHora($model->fecha_inicio);
                $model->fecha_fin = $this->normalizarFechaHora($model->fecha_fin);

                if (empty($model->slug) && trim((string) $model->titulo) !== '') {
                    $model->slug = $this->generarSlugUnico($model->titulo, (int) $model->id_evento);
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Evento actualizado correctamente.'));
                    return $this->redirect(['view', 'id_evento' => $model->id_evento]);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_evento)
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

    /**
     * Inscripción y emisión de entrada con código QR controlando el aforo total y registrando pago si aplica
     */
    public function actionInscribirse($id_evento)
    {
        $evento = $this->findModel($id_evento);

        if (!$evento->isActivo() || ($evento->negocio !== null && !(int) $evento->negocio->activo)) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Este evento no admite inscripciones actualmente.'));
            return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
        }

        $numEntradas = (int) $this->request->post('num_entradas', 1);
        if ($numEntradas < 1) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Debes solicitar al menos una entrada.'));
            return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
        }

        // 1. Comprobar que el evento no ha finalizado
        $dtFin = \DateTime::createFromFormat('Y-m-d H:i:s', (string) $evento->fecha_fin);
        if ($dtFin !== false && $dtFin->getTimestamp() < time()) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Este evento ya ha finalizado.'));
            return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Bloquear fila del evento en InnoDB para evitar sobreventa simultánea
            Yii::$app->db->createCommand(
                'SELECT id_evento FROM evento WHERE id_evento = :id FOR UPDATE',
                [':id' => $evento->id_evento]
            )->queryScalar();

            // 2. Comprobar aforo disponible
            $ocupadas = (int) AsistenteEvento::find()
                ->where(['id_evento' => $evento->id_evento])
                ->sum('num_entradas');

            if (($ocupadas + $numEntradas) > (int) $evento->aforo_total) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('app', 'No quedan suficientes plazas disponibles para este evento.'));
                return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
            }

            // 3. Crear registro de asistencia con código QR único
            $asistente = new AsistenteEvento();
            $asistente->loadDefaultValues();
            $asistente->id_evento = $evento->id_evento;
            $asistente->id_usuario = (int) Yii::$app->user->id;
            $asistente->num_entradas = $numEntradas;
            $asistente->codigo_entrada_qr = $this->generarCodigoQr((int) $evento->id_evento);

            // 4. Si tiene coste, registrar pago simulado (id_reserva = NULL) y vincularlo en id_pago
            $total = round((float) $evento->precio_entrada * $numEntradas, 2);
            if ($total > 0) {
                $metodoPago = (string) $this->request->post('metodo_pago', 'tarjeta');
                if (!in_array($metodoPago, ['tarjeta', 'paypal', 'otro'], true)) {
                    $metodoPago = 'tarjeta';
                }

                $pago = new Pago();
                $pago->id_reserva = null;
                $pago->metodo_pago = $metodoPago;
                $pago->tipo_cobro = Pago::TIPO_COBRO_TOTAL;
                $pago->importe = $total;
                $pago->moneda = 'EUR';
                $pago->referencia_pasarela = 'EVT-PAY-' . strtoupper(bin2hex(random_bytes(5)));
                $pago->estado_pago = Pago::ESTADO_PAGO_PAGADO;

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
     * Pantalla / acción de lectura y acreditación de entradas QR para el gestor del negocio o admin
     */
    public function actionValidarQr()
    {
        $codigo = trim((string) $this->request->post('codigo_entrada_qr', $this->request->get('codigo', '')));
        $entrada = null;

        if ($codigo !== '') {
            $entrada = AsistenteEvento::findOne(['codigo_entrada_qr' => $codigo]);

            if ($entrada === null || $entrada->evento === null) {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Código QR no válido o inexistente.'));
                $entrada = null;
            } else {
                // Verificar que quien escanea es el gestor del negocio del evento o administrador
                $this->verificarPropietario($entrada->evento);

                if ((int) $entrada->asistencia_confirmada === 1) {
                    Yii::$app->session->setFlash('warning', Yii::t('app', 'ATENCIÓN: Esta entrada ya fue validada anteriormente.'));
                } else {
                    $entrada->asistencia_confirmada = 1;
                    if ($entrada->save(false, ['asistencia_confirmada'])) {
                        Yii::$app->session->setFlash('success', Yii::t('app', 'Entrada válida ({n} plazas). Asistencia confirmada.', [
                            'n' => (int) $entrada->num_entradas,
                        ]));
                    } else {
                        Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo confirmar la asistencia.'));
                    }
                }
            }
        }

        return $this->render('validar-qr', [
            'codigo' => $codigo,
            'entrada' => $entrada,
        ]);
    }

    /**
     * Denunciar un evento (tabla incidencia) y desactivarlo preventivamente si alcanza el umbral
     */
    public function actionDenunciar($id_evento)
    {
        $model = $this->findModel($id_evento);
        $userId = (int) Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esGestor = ($model->negocio !== null && (int) $model->negocio->id_usuario_gestor === $userId);

        if (!$model->isActivo()) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Este evento ya está desactivado y pendiente de revisión.'));
            return $this->redirect(($esAdmin || $esGestor) ? ['view', 'id_evento' => $model->id_evento] : ['index']);
        }

        if ($esGestor) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes denunciar un evento de tu propio establecimiento.'));
            return $this->redirect(['view', 'id_evento' => $model->id_evento]);
        }

        // Prefijo único para distinguir denuncias de este evento frente a las del negocio (incidencia no tiene id_evento)
        $marcador = '[EVENTO #' . (int) $model->id_evento . ']';

        $yaDenunciado = Incidencia::find()
            ->where([
                'clase' => 'D',
                'id_negocio' => $model->id_negocio,
                'id_usuario_origen' => $userId,
                'id_comentario' => null,
                'id_reserva' => null,
                'fecha_aceptacion_moderador' => null,
            ])
            ->andWhere(['like', 'texto', $marcador . '%', false])
            ->exists();

        if ($yaDenunciado) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes una denuncia pendiente sobre este evento.'));
            return $this->redirect(['view', 'id_evento' => $model->id_evento]);
        }

        $denuncia = new Incidencia();
        $denuncia->clase = 'D';
        $denuncia->texto = $marcador . ' ' . Yii::t('app', 'Denuncia sobre el evento "{titulo}".', [
            'titulo' => $model->titulo,
        ]);
        $denuncia->id_usuario_origen = $userId;
        $denuncia->id_usuario_destino = null; // Cola de moderación
        $denuncia->id_negocio = $model->id_negocio;

        if (!$denuncia->save(false)) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la denuncia.'));
            return $this->redirect(['view', 'id_evento' => $model->id_evento]);
        }

        $numDenuncias = (int) Incidencia::find()
            ->where([
                'clase' => 'D',
                'id_negocio' => $model->id_negocio,
                'id_comentario' => null,
                'id_reserva' => null,
                'fecha_aceptacion_moderador' => null,
            ])
            ->andWhere(['like', 'texto', $marcador . '%', false])
            ->count();

        $cfg = Configuracion::findOne(['variable' => 'numero_denuncias_bloqueo']);
        $umbral = ($cfg !== null && (int) $cfg->valor > 0) ? (int) $cfg->valor : 5;

        if ($numDenuncias >= $umbral && $model->isActivo()) {
            $model->desactivar();
            $model->save(false, ['activo']);

            $bloqueo = new Incidencia();
            $bloqueo->clase = 'B';
            $bloqueo->texto = $marcador . ' ' . Yii::t('app', 'Evento "{titulo}" desactivado automáticamente al alcanzar {n} denuncias.', [
                'titulo' => $model->titulo,
                'n' => $numDenuncias,
            ]);
            $bloqueo->id_usuario_origen = null; // Generado por el sistema
            $bloqueo->id_usuario_destino = null; // Cola de moderación
            $bloqueo->id_negocio = $model->id_negocio;
            $bloqueo->save(false);
        }

        Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada.'));

        // Si el evento acaba de quedar inactivo, evitar devolver un 404 al denunciante
        if (!$model->isActivo() && !$esAdmin && !$esGestor) {
            return $this->redirect(['index']);
        }

        return $this->redirect(['view', 'id_evento' => $model->id_evento]);
    }

    /**
     * Genera un slug único respetando el máximo de 200 caracteres de la columna slug
     */
    protected function generarSlugUnico($titulo, $excluirId = null)
    {
        $base = Inflector::slug((string) $titulo);
        if ($base === '') {
            $base = 'evento';
        }
        $base = substr($base, 0, 190);
        $slug = $base;
        $contador = 2;

        while (true) {
            $query = Evento::find()->where(['slug' => $slug]);
            if ($excluirId !== null) {
                $query->andWhere(['!=', 'id_evento', $excluirId]);
            }
            if (!$query->exists()) {
                return $slug;
            }
            $sufijo = '-' . $contador;
            $slug = substr($base, 0, 200 - strlen($sufijo)) . $sufijo;
            $contador++;
        }
    }

    protected function generarCodigoQr($idEvento)
    {
        do {
            $codigo = 'EVT-' . $idEvento . '-' . strtoupper(bin2hex(random_bytes(6)));
        } while (AsistenteEvento::find()->where(['codigo_entrada_qr' => $codigo])->exists());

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

    /**
     * Comprueba que el usuario logueado es el gestor del negocio propietario del evento o administrador
     */
    protected function verificarPropietario(Evento $model)
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes iniciar sesión.'));
        }
        $esGestor = ($model->negocio !== null && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario);
        if (!$esGestor && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para gestionar este evento.'));
        }
    }

    protected function findModel($id_evento)
    {
        $model = Evento::findOne(['id_evento' => $id_evento]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El evento solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esGestor = ($usuario !== null && $model->negocio !== null && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario);
        $negocioActivo = ($model->negocio !== null && (int) $model->negocio->activo === 1);

        // Si el evento o su negocio están inactivos, solo lo ven su gestor o el administrador
        if ((!$model->isActivo() || !$negocioActivo) && !$esAdmin && !$esGestor) {
            throw new NotFoundHttpException(Yii::t('app', 'Este evento no está disponible públicamente.'));
        }

        return $model;
    }
}