<?php

namespace app\controllers;

use Yii;
use app\models\Comentario;
use app\models\ComentarioSearch;
use app\models\Negocio;
use app\models\Reserva;
use app\models\Incidencia;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class ComentarioController extends Controller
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
                            'actions' => ['create', 'denunciar'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            'actions' => ['responder'],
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
                        'denunciar' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new ComentarioSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView(int $id_comentario)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_comentario),
        ]);
    }

    public function actionCreate(?int $id_reserva = null)
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        $post = $this->request->isPost ? $this->request->post() : [];
        $postComentario = (isset($post['Comentario']) && is_array($post['Comentario'])) ? $post['Comentario'] : [];

        $targetReservaId = $id_reserva;
        if ($targetReservaId === null && isset($postComentario['id_reserva']) && is_numeric($postComentario['id_reserva']) && (int) $postComentario['id_reserva'] > 0) {
            $targetReservaId = (int) $postComentario['id_reserva'];
        }

        if (!$esAdmin && $targetReservaId === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes seleccionar una reserva completada para valorar.'));
        }

        $model = new Comentario();
        $model->loadDefaultValues();

        $reserva = null;
        if ($targetReservaId !== null) {
            $reserva = Reserva::findOne($targetReservaId);
            if ($reserva === null) {
                throw new NotFoundHttpException(Yii::t('app', 'La reserva indicada no existe.'));
            }
            if ((int) $reserva->id_usuario !== (int) $usuario->id_usuario && !$esAdmin) {
                throw new ForbiddenHttpException(Yii::t('app', 'No puedes valorar una reserva que no es tuya.'));
            }
            if ((int) $reserva->estado !== Reserva::ESTADO_COMPLETADA && !$esAdmin) {
                throw new ForbiddenHttpException(Yii::t('app', 'Solo puedes valorar reservas ya completadas.'));
            }

            if (!$esAdmin) {
                $yaValorada = Comentario::find()
                    ->where(['id_reserva' => $reserva->id_reserva, 'id_comentario_padre' => null])
                    ->exists();
                if ($yaValorada) {
                    Yii::$app->session->setFlash('warning', Yii::t('app', 'Ya has publicado una valoración para esta reserva.'));
                    return $this->redirect(['/reserva/view', 'id_reserva' => $reserva->id_reserva]);
                }
            }

            $model->id_reserva = $reserva->id_reserva;
            $model->id_negocio = $reserva->id_negocio;
        }

        $model->scenario = $esAdmin
            ? Comentario::SCENARIO_ADMIN
            : ($reserva !== null ? Comentario::SCENARIO_VALORAR_RESERVA : Comentario::SCENARIO_DEFAULT);
        $model->id_usuario = (int) $usuario->id_usuario;

        if ($this->request->isPost && $model->load($post)) {
            if ($esAdmin && empty($model->id_usuario)) {
                $model->id_usuario = (int) $usuario->id_usuario;
            }
            if ($esAdmin && $reserva !== null && empty($model->id_negocio)) {
                $model->id_negocio = $reserva->id_negocio;
            }

            if (
                !$esAdmin
                && is_numeric($model->id_negocio)
                && !Negocio::find()->where(['id_negocio' => (int) $model->id_negocio, 'activo' => 1])->exists()
            ) {
                $model->addError('id_negocio', Yii::t('app', 'El establecimiento seleccionado no está disponible.'));
                return $this->render('create', ['model' => $model]);
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Gracias por publicar tu valoración.'));
                return $this->redirect(['/negocio/view', 'id_negocio' => $model->id_negocio]);
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionResponder(int $id_comentario)
    {
        $padre = $this->findModel($id_comentario);
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        if (($padre->negocio === null || (int) $padre->negocio->id_usuario_gestor !== (int) $usuario->id_usuario) && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'Solo el propietario del negocio puede responder a este comentario.'));
        }

        $respuesta = new Comentario(['scenario' => Comentario::SCENARIO_RESPONDER]);
        $respuesta->loadDefaultValues();
        $respuesta->id_negocio = $padre->id_negocio;
        $respuesta->id_reserva = $padre->id_reserva;
        $respuesta->id_usuario = (int) $usuario->id_usuario;
        $respuesta->id_comentario_padre = $padre->id_comentario;
        $respuesta->puntuacion = null;

        if ($this->request->isPost && $respuesta->load($this->request->post()) && $respuesta->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Respuesta publicada correctamente.'));
            return $this->redirect(['/negocio/view', 'id_negocio' => $padre->id_negocio]);
        }

        return $this->render('create', ['model' => $respuesta]);
    }

    public function actionDenunciar(int $id_comentario)
    {
        $model = $this->findModel($id_comentario);
        $userId = (int) Yii::$app->user->id;
        $esAdmin = Yii::$app->user->identity->esAdministrador();

        if ((int) $model->id_usuario === $userId) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes denunciar tu propio comentario.'));
            return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            $existe = Yii::$app->db->createCommand(
                'SELECT id_comentario FROM {{%comentario}} WHERE id_comentario = :id FOR UPDATE',
                [':id' => $model->id_comentario]
            )->queryScalar();
            if ($existe === false) {
                $tx->rollBack();
                throw new NotFoundHttpException(Yii::t('app', 'El comentario solicitado no existe.'));
            }

            $model->refresh();

            if ((int) $model->bloqueado === 1) {
                $tx->rollBack();
                Yii::$app->session->setFlash('info', Yii::t('app', 'Este comentario ya está bloqueado y pendiente de revisión.'));
                return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
            }

            $yaDenunciado = Incidencia::find()
                ->where([
                    'clase' => Incidencia::CLASE_DENUNCIA,
                    'id_comentario' => $model->id_comentario,
                    'id_usuario_origen' => $userId,
                    'fecha_aceptacion_moderador' => null,
                ])
                ->exists();

            if ($yaDenunciado) {
                $tx->rollBack();
                Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes una denuncia pendiente sobre este comentario.'));
                return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
            }

            $denuncia = new Incidencia([
                'clase' => Incidencia::CLASE_DENUNCIA,
                'texto' => Yii::t('app', 'Denuncia sobre el comentario #{id} del negocio #{negocio}.', [
                    'id' => $model->id_comentario,
                    'negocio' => $model->id_negocio,
                ]),
                'id_usuario_origen' => $userId,
                'id_usuario_destino' => null,
                'id_negocio' => $model->id_negocio,
                'id_reserva' => $model->id_reserva,
                'id_comentario' => $model->id_comentario,
            ]);

            if (!$denuncia->save()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la denuncia.'));
                return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
            }

            if (!$model->denunciar()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar el contador de denuncias del comentario.'));
                return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
            }

            if ((bool) $model->bloqueado) {
                $bloqueo = new Incidencia([
                    'clase' => Incidencia::CLASE_BLOQUEO,
                    'texto' => Yii::t('app', 'Comentario #{id} bloqueado automáticamente al alcanzar {n} denuncias.', [
                        'id' => $model->id_comentario,
                        'n' => (int) $model->num_denuncias,
                    ]),
                    'id_usuario_origen' => null,
                    'id_usuario_destino' => null,
                    'id_negocio' => $model->id_negocio,
                    'id_reserva' => $model->id_reserva,
                    'id_comentario' => $model->id_comentario,
                ]);
                if (!$bloqueo->save()) {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar el aviso de bloqueo.'));
                    return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
                }
            }

            $tx->commit();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada.'));
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        }

        return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
    }

    public function actionUpdate(int $id_comentario)
    {
        $model = $this->findModel($id_comentario);
        $model->scenario = Comentario::SCENARIO_ADMIN;

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Comentario actualizado correctamente.'));
            return $this->redirect(['view', 'id_comentario' => $model->id_comentario]);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_comentario)
    {
        $this->findModel($id_comentario)->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Comentario eliminado correctamente.'));

        return $this->redirect(['index']);
    }

    protected function resolverRedireccionDenuncia(Comentario $model, bool $esAdmin, int $userId)
    {
        $fallback = ['/negocio/view', 'id_negocio' => $model->id_negocio];

        if ((int) $model->bloqueado === 1 && !$esAdmin && (int) $model->id_usuario !== $userId) {
            return $this->redirect($fallback);
        }

        $referrer = (string) $this->request->referrer;
        $hostInfo = (string) $this->request->hostInfo;
        if ($referrer !== '' && $hostInfo !== '' && str_starts_with($referrer, $hostInfo . '/')) {
            return $this->redirect($referrer);
        }

        return $this->redirect($fallback);
    }

    protected function findModel(int $id_comentario): Comentario
    {
        $model = Comentario::find()
            ->with('negocio')
            ->where(['id_comentario' => $id_comentario])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario !== null && $usuario->esAdministrador();
        $esAutor = $usuario !== null && (int) $model->id_usuario === (int) $usuario->id_usuario;
        $esGestor = $usuario !== null && $model->negocio !== null && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;

        if ((int) $model->bloqueado === 1 && !$esAdmin && !$esAutor) {
            throw new NotFoundHttpException(Yii::t('app', 'Este comentario no está disponible.'));
        }

        if ($model->negocio !== null && !(int) $model->negocio->activo && !$esAdmin && !$esGestor && !$esAutor) {
            throw new NotFoundHttpException(Yii::t('app', 'Este comentario no está disponible.'));
        }

        return $model;
    }
}