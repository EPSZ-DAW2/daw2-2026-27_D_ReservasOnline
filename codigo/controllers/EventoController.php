<?php

namespace app\controllers;

use Yii;
use app\models\Evento;
use app\models\EventoSearch;
use app\models\AsistenteEvento;
use app\models\Negocio;
use app\models\Incidencia;
use app\models\Configuracion;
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

        $plazasDisponibles = max(0, $model->aforo_maximo - $entradasVendidas);

        return $this->render('view', [
            'model' => $model,
            'plazasDisponibles' => $plazasDisponibles,
        ]);
    }

    public function actionCreate()
    {
        $model = new Evento();
        $usuario = Yii::$app->user->identity;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Asignar organizador automáticamente (salvo que un admin elija otro)
            if (!$usuario->esAdministrador() || empty($model->id_organizador)) {
                $model->id_organizador = $usuario->id_usuario;
            }

            // Si el gestor asocia el evento a un negocio, comprobar que es suyo
            if (!empty($model->id_negocio) && !$usuario->esAdministrador()) {
                $negocio = Negocio::findOne($model->id_negocio);
                if ($negocio === null || $negocio->id_usuario_gestor !== $usuario->id_usuario) {
                    throw new ForbiddenHttpException(Yii::t('app', 'No puedes asociar un evento a un negocio que no es tuyo.'));
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Evento creado correctamente.'));
                return $this->redirect(['view', 'id_evento' => $model->id_evento]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_evento)
    {
        $model = $this->findModel($id_evento);
        $this->verificarPropietario($model);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Evento actualizado correctamente.'));
            return $this->redirect(['view', 'id_evento' => $model->id_evento]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_evento)
    {
        $model = $this->findModel($id_evento);
        $this->verificarPropietario($model);

        $model->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Evento eliminado.'));

        return $this->redirect(['index']);
    }

    /**
     * Inscripción y emisión de entrada con código QR controlando el aforo máximo
     */
    public function actionInscribirse($id_evento)
    {
        $evento = $this->findModel($id_evento);
        $numEntradas = max(1, (int) $this->request->post('num_entradas', 1));

        // 1. Comprobar que el evento no ha finalizado
        if (strtotime($evento->fecha_hora_fin) < time()) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Este evento ya ha finalizado.'));
            return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
        }

        // 2. Comprobar aforo disponible
        $ocupadas = (int) AsistenteEvento::find()
            ->where(['id_evento' => $evento->id_evento])
            ->sum('num_entradas');

        if (($ocupadas + $numEntradas) > $evento->aforo_maximo) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No quedan suficientes plazas disponibles para este evento.'));
            return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
        }

        // 3. Crear registro de asistencia con código QR único
        $asistente = new AsistenteEvento();
        $asistente->id_evento = $evento->id_evento;
        $asistente->id_usuario = Yii::$app->user->id;
        $asistente->num_entradas = $numEntradas;
        $asistente->importe_pagado = $evento->precio_entrada * $numEntradas;
        $asistente->codigo_entrada_qr = 'EVT-' . $evento->id_evento . '-' . strtoupper(bin2hex(random_bytes(6)));

        if ($asistente->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Inscripción completada. Tu código QR es: {qr}', [
                'qr' => $asistente->codigo_entrada_qr,
            ]));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo procesar la inscripción.'));
        }

        return $this->redirect(['view', 'id_evento' => $evento->id_evento]);
    }

    /**
     * Pantalla / acción de lectura y acreditación de entradas QR para el organizador
     */
    public function actionValidarQr()
    {
        $codigo = trim((string) $this->request->post('codigo_entrada_qr', $this->request->get('codigo', '')));
        $entrada = null;

        if ($codigo !== '') {
            $entrada = AsistenteEvento::findOne(['codigo_entrada_qr' => $codigo]);

            if ($entrada === null) {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Código QR no válido o inexistente.'));
            } else {
                // Verificar que el gestor que escanea es el organizador del evento
                $this->verificarPropietario($entrada->evento);

                if ($entrada->asistencia_confirmada) {
                    Yii::$app->session->setFlash('warning', Yii::t('app', 'ATENCIÓN: Esta entrada ya fue validada anteriormente.'));
                } else {
                    $entrada->asistencia_confirmada = 1;
                    $entrada->save(false, ['asistencia_confirmada']);
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Entrada válida ({n} plazas). Asistencia confirmada.', [
                        'n' => $entrada->num_entradas,
                    ]));
                }
            }
        }

        return $this->render('validar-qr', [
            'codigo' => $codigo,
            'entrada' => $entrada,
        ]);
    }

    /**
     * Denunciar un evento y bloquearlo preventivamente si supera el umbral
     */
    public function actionDenunciar($id_evento)
    {
        $model = $this->findModel($id_evento);
        $model->num_denuncias += 1;

        $cfg = Configuracion::findOne(['variable' => 'numero_denuncias_bloqueo']);
        $umbral = $cfg !== null ? (int) $cfg->valor : 5;

        if ($model->num_denuncias >= $umbral && !$model->bloqueado) {
            $model->bloqueado = 1;

            $incidencia = new Incidencia();
            $incidencia->clase = 'D';
            $incidencia->texto = Yii::t('app', 'Evento #{id} ("{titulo}") bloqueado por acumulación de denuncias.', [
                'id' => $model->id_evento,
                'titulo' => $model->titulo,
            ]);
            $incidencia->id_usuario_origen = Yii::$app->user->id;
            $incidencia->id_negocio = $model->id_negocio;
            $incidencia->save(false);
        }

        $model->save(false, ['num_denuncias', 'bloqueado']);
        Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada.'));

        return $this->redirect(['view', 'id_evento' => $model->id_evento]);
    }

    /**
     * Comprueba que el usuario logueado es el organizador del evento o administrador
     */
    protected function verificarPropietario(Evento $model)
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes iniciar sesión.'));
        }
        if ($model->id_organizador !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para gestionar este evento.'));
        }
    }

    protected function findModel($id_evento)
    {
        $model = Evento::findOne(['id_evento' => $id_evento]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El evento solicitado no existe.'));
        }

        // Si el evento es privado (publico=0) o está bloqueado, solo su organizador o el admin pueden verlo
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esOrganizador = ($usuario !== null && $model->id_organizador === $usuario->id_usuario);

        if ((!$model->publico || $model->bloqueado) && !$esAdmin && !$esOrganizador) {
            throw new NotFoundHttpException(Yii::t('app', 'Este evento no está disponible públicamente.'));
        }

        return $model;
    }
}