<?php

namespace app\controllers;

use Yii;
use app\models\Negocio;
use app\models\NegocioSearch;
use app\models\Seguimiento;
use app\models\Incidencia;
use app\models\Configuracion;
use app\models\Evento;
use app\models\HorarioSemanal;
use app\models\Servicio;
use yii\db\IntegrityException;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class NegocioController extends Controller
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
                            'actions' => ['seguir', 'denunciar'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            'actions' => ['create', 'update', 'delete'],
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
                        'seguir' => ['POST'],
                        'denunciar' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new NegocioSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView(int $id_negocio)
    {
        $model = $this->findModel($id_negocio);

        $siguiendo = false;
        if (!Yii::$app->user->isGuest) {
            $siguiendo = Seguimiento::find()
                ->where([
                    'id_usuario' => (int) Yii::$app->user->id,
                    'id_negocio' => $model->id_negocio,
                ])
                ->exists();
        }

        $servicios = Servicio::find()
            ->where(['id_negocio' => $model->id_negocio, 'activo' => 1])
            ->orderBy(['nombre' => SORT_ASC])
            ->all();

        $horarios = HorarioSemanal::find()
            ->where(['id_negocio' => $model->id_negocio, 'id_recurso' => null])
            ->orderBy(['dia_semana' => SORT_ASC, 'hora_apertura' => SORT_ASC])
            ->all();

        $eventos = Evento::find()
            ->where(['id_negocio' => $model->id_negocio, 'activo' => Evento::ACTIVO])
            ->andWhere(['>=', 'fecha_fin', date('Y-m-d H:i:s')])
            ->orderBy(['fecha_inicio' => SORT_ASC])
            ->all();

        return $this->render('view', [
            'model' => $model,
            'siguiendo' => $siguiendo,
            'servicios' => $servicios,
            'horarios' => $horarios,
            'eventos' => $eventos,
        ]);
    }

    public function actionCreate()
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        $model = new Negocio([
            'scenario' => $esAdmin ? Negocio::SCENARIO_ADMIN : Negocio::SCENARIO_DEFAULT,
        ]);
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post())) {
            if (!$esAdmin) {
                $model->id_usuario_gestor = (int) $usuario->id_usuario;
                $model->activo = Negocio::ACTIVO;
            } elseif (!is_array($model->id_usuario_gestor) && trim((string) $model->id_usuario_gestor) === '') {
                $model->id_usuario_gestor = (int) $usuario->id_usuario;
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Establecimiento creado correctamente.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $this->verificarPropietario($model);

        $usuario = Yii::$app->user->identity;
        $model->scenario = $usuario->esAdministrador() ? Negocio::SCENARIO_ADMIN : Negocio::SCENARIO_DEFAULT;

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Datos del negocio actualizados.'));
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $this->verificarPropietario($model);

        try {
            if ($model->delete() !== false) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Negocio eliminado correctamente.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el establecimiento.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar el establecimiento porque tiene reservas o registros asociados. Puedes desactivarlo en su lugar.')
            );
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        return $this->redirect(['index']);
    }

    public function actionSeguir(int $id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $userId = (int) Yii::$app->user->id;

        $tx = Yii::$app->db->beginTransaction();
        try {
            // Serializar altas y bajas de seguimiento del mismo usuario para evitar duplicados por carrera
            Yii::$app->db->createCommand(
                'SELECT id_usuario FROM {{%usuario}} WHERE id_usuario = :id FOR UPDATE',
                [':id' => $userId]
            )->queryScalar();

            $seguimiento = Seguimiento::findOne([
                'id_usuario' => $userId,
                'id_negocio' => $model->id_negocio,
            ]);

            if ($seguimiento !== null) {
                if ($seguimiento->delete() !== false) {
                    Yii::$app->session->setFlash('info', Yii::t('app', 'Has dejado de seguir a {nombre}.', ['nombre' => $model->nombre]));
                } else {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo dejar de seguir al establecimiento.'));
                    return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
                }
            } else {
                $nuevo = new Seguimiento([
                    'id_usuario' => $userId,
                    'id_negocio' => $model->id_negocio,
                ]);
                if ($nuevo->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Ahora sigues a {nombre}.', ['nombre' => $model->nombre]));
                } else {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar el seguimiento.'));
                    return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
                }
            }

            $tx->commit();
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar el seguimiento.'));
        }

        return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
    }

    public function actionDenunciar(int $id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $userId = (int) Yii::$app->user->id;
        $esAdmin = Yii::$app->user->identity->esAdministrador();

        if ((int) $model->id_usuario_gestor === $userId) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes denunciar tu propio establecimiento.'));
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            $existe = Yii::$app->db->createCommand(
                'SELECT id_negocio FROM {{%negocio}} WHERE id_negocio = :id FOR UPDATE',
                [':id' => $model->id_negocio]
            )->queryScalar();
            if ($existe === false) {
                $tx->rollBack();
                throw new NotFoundHttpException(Yii::t('app', 'El establecimiento solicitado no existe.'));
            }

            $model->refresh();
            if (!$model->isActivo()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('info', Yii::t('app', 'Este establecimiento ya está desactivado y pendiente de revisión.'));
                return $this->redirect($esAdmin ? ['view', 'id_negocio' => $model->id_negocio] : ['index']);
            }

            // Excluir denuncias de eventos (prefijo "[EVENTO #") para no mezclar contadores ni duplicados
            $baseQuery = Incidencia::find()
                ->where([
                    'clase' => Incidencia::CLASE_DENUNCIA,
                    'id_negocio' => $model->id_negocio,
                    'id_comentario' => null,
                    'id_reserva' => null,
                    'fecha_aceptacion_moderador' => null,
                ])
                ->andWhere(['not like', 'texto', '[EVENTO #%', false]);

            if ((clone $baseQuery)->andWhere(['id_usuario_origen' => $userId])->exists()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes una denuncia pendiente sobre este establecimiento.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }

            $denuncia = new Incidencia([
                'clase' => Incidencia::CLASE_DENUNCIA,
                'texto' => Yii::t('app', 'Denuncia sobre el negocio #{id} ("{nombre}").', [
                    'id' => $model->id_negocio,
                    'nombre' => $model->nombre,
                ]),
                'id_usuario_origen' => $userId,
                'id_usuario_destino' => null,
                'id_negocio' => $model->id_negocio,
            ]);

            if (!$denuncia->save()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la denuncia.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }

            $numDenuncias = (int) $baseQuery->count();
            $umbral = Configuracion::getInt('numero_denuncias_bloqueo', 5);
            if ($umbral <= 0) {
                $umbral = 5;
            }

            if ($numDenuncias >= $umbral) {
                $model->activo = Negocio::INACTIVO;
                if (!$model->save(false, ['activo'])) {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar el estado del establecimiento.'));
                    return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
                }

                $bloqueo = new Incidencia([
                    'clase' => Incidencia::CLASE_BLOQUEO,
                    'texto' => Yii::t('app', 'Negocio #{id} ("{nombre}") desactivado automáticamente al alcanzar {n} denuncias.', [
                        'id' => $model->id_negocio,
                        'nombre' => $model->nombre,
                        'n' => $numDenuncias,
                    ]),
                    'id_usuario_origen' => null,
                    'id_usuario_destino' => null,
                    'id_negocio' => $model->id_negocio,
                ]);
                if (!$bloqueo->save()) {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar el aviso de bloqueo.'));
                    return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
                }
            }

            $tx->commit();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada por un administrador.'));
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

        if (!$model->isActivo() && !$esAdmin) {
            return $this->redirect(['index']);
        }

        return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
    }

    protected function verificarPropietario(Negocio $model): void
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes iniciar sesión.'));
        }
        if ((int) $model->id_usuario_gestor !== (int) $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para gestionar este establecimiento.'));
        }
    }

    protected function findModel(int $id_negocio): Negocio
    {
        $model = Negocio::findOne(['id_negocio' => $id_negocio]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El establecimiento solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario !== null && $usuario->esAdministrador();
        $esPropietario = $usuario !== null && (int) $model->id_usuario_gestor === (int) $usuario->id_usuario;

        if (!$model->isActivo() && !$esAdmin && !$esPropietario) {
            throw new NotFoundHttpException(Yii::t('app', 'Este establecimiento no está disponible actualmente.'));
        }

        return $model;
    }
}
