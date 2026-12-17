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
use yii\helpers\HtmlPurifier;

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
                            // Invitados (?) y usuarios logueados (@) pueden consultar reseñas públicas
                            'actions' => ['index', 'view'],
                            'allow' => true,
                            'roles' => ['?', '@'],
                        ],
                        [
                            // Usuarios registrados pueden publicar reseña y denunciar
                            'actions' => ['create', 'denunciar'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo gestores (propietarios) y administradores pueden responder a comentarios
                            'actions' => ['responder'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                        [
                            // Solo el administrador puede editar o borrar comentarios tras su publicación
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

    public function actionView($id_comentario)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_comentario),
        ]);
    }

    /**
     * Publicar valoración y comentario (vinculados a reserva completada si se indica id_reserva)
     */
    public function actionCreate($id_reserva = null)
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $model = new Comentario();
        $model->loadDefaultValues();

        $post = $this->request->isPost ? $this->request->post() : [];
        $postComentario = (isset($post['Comentario']) && is_array($post['Comentario'])) ? $post['Comentario'] : [];

        // Priorizar id_reserva de GET; si no llega, inspeccionar también el enviado por POST
        $targetReservaId = null;
        if ($id_reserva !== null && $id_reserva !== '') {
            $targetReservaId = (int) $id_reserva;
        } elseif (!empty($postComentario['id_reserva'])) {
            $targetReservaId = (int) $postComentario['id_reserva'];
        }

        $reserva = null;
        if ($targetReservaId !== null) {
            $reserva = Reserva::findOne($targetReservaId);
            if ($reserva === null) {
                throw new NotFoundHttpException(Yii::t('app', 'La reserva indicada no existe.'));
            }

            // 1. Verificar que la reserva pertenece al usuario y está completada (estado = 2)
            if ((int) $reserva->id_usuario !== (int) $usuario->id_usuario && !$esAdmin) {
                throw new ForbiddenHttpException(Yii::t('app', 'No puedes valorar una reserva que no es tuya.'));
            }
            if ((int) $reserva->estado !== 2 && !$esAdmin) {
                throw new ForbiddenHttpException(Yii::t('app', 'Solo puedes valorar reservas ya completadas.'));
            }

            // 2. Evitar doble valoración raíz sobre la misma reserva
            $yaValorada = Comentario::find()
                ->where(['id_reserva' => $reserva->id_reserva, 'id_comentario_padre' => null])
                ->exists();
            if ($yaValorada) {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Ya has publicado una valoración para esta reserva.'));
                return $this->redirect(['/reserva/view', 'id_reserva' => $reserva->id_reserva]);
            }

            $model->id_reserva = $reserva->id_reserva;
            $model->id_negocio = $reserva->id_negocio;
            $model->id_usuario = (int) $usuario->id_usuario;
        } elseif (!$esAdmin) {
            $model->id_usuario = (int) $usuario->id_usuario;
        }

        if ($this->request->isPost) {
            if (isset($post['Comentario']) && is_array($post['Comentario'])) {
                unset(
                    $post['Comentario']['id_comentario'],
                    $post['Comentario']['fecha_creacion'],
                    $post['Comentario']['num_denuncias'],
                    $post['Comentario']['fecha_primera_denuncia'],
                    $post['Comentario']['bloqueado'],
                    $post['Comentario']['motivo_bloqueo']
                );
                if (!$esAdmin) {
                    unset($post['Comentario']['id_usuario'], $post['Comentario']['id_comentario_padre']);
                    if ($reserva !== null) {
                        unset($post['Comentario']['id_reserva'], $post['Comentario']['id_negocio']);
                    }
                }
            }

            if ($model->load($post)) {
                // Blindar autoría, reserva y estado de moderación
                $model->num_denuncias = 0;
                $model->fecha_primera_denuncia = null;
                $model->bloqueado = 0;
                $model->motivo_bloqueo = null;

                if (!$esAdmin) {
                    $model->id_usuario = (int) $usuario->id_usuario;
                    $model->id_comentario_padre = null;
                    if ($reserva !== null) {
                        $model->id_reserva = $reserva->id_reserva;
                        $model->id_negocio = $reserva->id_negocio;
                    }
                } else {
                    if (empty($model->id_usuario)) {
                        $model->id_usuario = (int) $usuario->id_usuario;
                    }
                    if ($reserva !== null) {
                        $model->id_reserva = $reserva->id_reserva;
                        if (empty($model->id_negocio)) {
                            $model->id_negocio = $reserva->id_negocio;
                        } elseif ((int) $model->id_negocio !== (int) $reserva->id_negocio) {
                            $model->addError('id_negocio', Yii::t('app', 'El negocio no coincide con la reserva seleccionada.'));
                            return $this->render('create', ['model' => $model]);
                        }
                    }
                }

                // Comprobar que el negocio existe y está activo (salvo administrador)
                $negocio = Negocio::findOne($model->id_negocio);
                if ($negocio === null || (!(int) $negocio->activo && !$esAdmin)) {
                    $model->addError('id_negocio', Yii::t('app', 'El establecimiento seleccionado no está disponible.'));
                    return $this->render('create', ['model' => $model]);
                }

                // Si un administrador publica una respuesta desde create, validar coherencia del padre
                if (!empty($model->id_comentario_padre)) {
                    $padre = Comentario::findOne($model->id_comentario_padre);
                    if ($padre === null || (int) $padre->id_negocio !== (int) $model->id_negocio) {
                        $model->addError('id_comentario_padre', Yii::t('app', 'El comentario padre no pertenece a este establecimiento.'));
                        return $this->render('create', ['model' => $model]);
                    }
                    $model->puntuacion = null;
                }

                // Sanitizar HTML y descartar entradas que queden vacías tras limpiar
                $model->texto = trim(HtmlPurifier::process((string) $model->texto));

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Gracias por publicar tu valoración.'));
                    return $this->redirect(['/negocio/view', 'id_negocio' => $model->id_negocio]);
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Respuesta del gestor de negocio a un comentario de cliente
     */
    public function actionResponder($id_comentario)
    {
        $padre = $this->findModel($id_comentario);
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        // Comprobar que el gestor es dueño del negocio comentado
        if (($padre->negocio === null || (int) $padre->negocio->id_usuario_gestor !== (int) $usuario->id_usuario) && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'Solo el propietario del negocio puede responder a este comentario.'));
        }

        $respuesta = new Comentario();
        $respuesta->loadDefaultValues();
        $respuesta->id_negocio = $padre->id_negocio;
        $respuesta->id_reserva = $padre->id_reserva;
        $respuesta->id_usuario = (int) $usuario->id_usuario;
        $respuesta->id_comentario_padre = $padre->id_comentario;
        $respuesta->puntuacion = null; // Las respuestas no llevan estrellas

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Comentario']) && is_array($post['Comentario'])) {
                unset(
                    $post['Comentario']['id_comentario'],
                    $post['Comentario']['id_negocio'],
                    $post['Comentario']['id_reserva'],
                    $post['Comentario']['id_usuario'],
                    $post['Comentario']['id_comentario_padre'],
                    $post['Comentario']['puntuacion'],
                    $post['Comentario']['num_denuncias'],
                    $post['Comentario']['fecha_primera_denuncia'],
                    $post['Comentario']['bloqueado'],
                    $post['Comentario']['motivo_bloqueo'],
                    $post['Comentario']['fecha_creacion']
                );
            }

            if ($respuesta->load($post)) {
                $respuesta->id_negocio = $padre->id_negocio;
                $respuesta->id_reserva = $padre->id_reserva;
                $respuesta->id_usuario = (int) $usuario->id_usuario;
                $respuesta->id_comentario_padre = $padre->id_comentario;
                $respuesta->puntuacion = null;
                $respuesta->num_denuncias = 0;
                $respuesta->fecha_primera_denuncia = null;
                $respuesta->bloqueado = 0;
                $respuesta->motivo_bloqueo = null;
                $respuesta->texto = trim(HtmlPurifier::process((string) $respuesta->texto));

                if ($respuesta->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Respuesta publicada correctamente.'));
                    return $this->redirect(['/negocio/view', 'id_negocio' => $padre->id_negocio]);
                }
            }
        }

        return $this->render('create', [
            'model' => $respuesta,
        ]);
    }

    /**
     * Denunciar un comentario, registrar la incidencia y bloquearlo automáticamente si alcanza el umbral
     */
    public function actionDenunciar($id_comentario)
    {
        $model = $this->findModel($id_comentario);
        $userId = (int) Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if ((int) $model->bloqueado === 1) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Este comentario ya está bloqueado y pendiente de revisión.'));
            return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
        }

        if ((int) $model->id_usuario === $userId) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes denunciar tu propio comentario.'));
            return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
        }

        $yaDenunciado = Incidencia::find()
            ->where([
                'clase' => 'D',
                'id_comentario' => $model->id_comentario,
                'id_usuario_origen' => $userId,
                'fecha_aceptacion_moderador' => null,
            ])
            ->exists();

        if ($yaDenunciado) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes una denuncia pendiente sobre este comentario.'));
            return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
        }

        $denuncia = new Incidencia();
        $denuncia->clase = 'D';
        $denuncia->texto = Yii::t('app', 'Denuncia sobre el comentario #{id} del negocio #{negocio}.', [
            'id' => $model->id_comentario,
            'negocio' => $model->id_negocio,
        ]);
        $denuncia->id_usuario_origen = $userId;
        $denuncia->id_usuario_destino = null; // Cola de moderación
        $denuncia->id_negocio = $model->id_negocio;
        $denuncia->id_reserva = $model->id_reserva;
        $denuncia->id_comentario = $model->id_comentario;

        if (!$denuncia->save(false)) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la denuncia.'));
            return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
        }

        $estabaBloqueado = (bool) $model->bloqueado;
        if (!$model->denunciar()) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar el contador de denuncias del comentario.'));
            return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
        }

        // Si esta denuncia provocó el bloqueo automático, avisar también con incidencia de bloqueo ('B')
        if (!$estabaBloqueado && (bool) $model->bloqueado) {
            $bloqueo = new Incidencia();
            $bloqueo->clase = 'B';
            $bloqueo->texto = Yii::t('app', 'Comentario #{id} bloqueado automáticamente al alcanzar {n} denuncias.', [
                'id' => $model->id_comentario,
                'n' => (int) $model->num_denuncias,
            ]);
            $bloqueo->id_usuario_origen = null; // Generado por el sistema
            $bloqueo->id_usuario_destino = null; // Cola de moderación
            $bloqueo->id_negocio = $model->id_negocio;
            $bloqueo->id_reserva = $model->id_reserva;
            $bloqueo->id_comentario = $model->id_comentario;
            $bloqueo->save(false);
        }

        Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada.'));
        return $this->resolverRedireccionDenuncia($model, $esAdmin, $userId);
    }

    public function actionUpdate($id_comentario)
    {
        $model = $this->findModel($id_comentario);
        $fechaCreacionOriginal = $model->fecha_creacion;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Comentario']) && is_array($post['Comentario'])) {
                unset($post['Comentario']['id_comentario'], $post['Comentario']['fecha_creacion']);
            }

            if ($model->load($post)) {
                $model->fecha_creacion = $fechaCreacionOriginal;

                if (!empty($model->id_comentario_padre)) {
                    if ((int) $model->id_comentario_padre === (int) $model->id_comentario) {
                        $model->addError('id_comentario_padre', Yii::t('app', 'Un comentario no puede ser respuesta de sí mismo.'));
                        return $this->render('update', ['model' => $model]);
                    }
                    $padre = Comentario::findOne($model->id_comentario_padre);
                    if ($padre === null || (int) $padre->id_negocio !== (int) $model->id_negocio) {
                        $model->addError('id_comentario_padre', Yii::t('app', 'El comentario padre no pertenece a este establecimiento.'));
                        return $this->render('update', ['model' => $model]);
                    }
                    $model->puntuacion = null;
                }

                if (!empty($model->id_reserva)) {
                    $reserva = Reserva::findOne($model->id_reserva);
                    if ($reserva === null || (int) $reserva->id_negocio !== (int) $model->id_negocio) {
                        $model->addError('id_reserva', Yii::t('app', 'La reserva seleccionada no pertenece a este establecimiento.'));
                        return $this->render('update', ['model' => $model]);
                    }
                }

                $model->texto = trim(HtmlPurifier::process((string) $model->texto));

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Comentario actualizado correctamente.'));
                    return $this->redirect(['view', 'id_comentario' => $model->id_comentario]);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_comentario)
    {
        $model = $this->findModel($id_comentario);
        $model->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Comentario eliminado correctamente.'));

        return $this->redirect(['index']);
    }

    /**
     * Redirige tras denunciar evitando 404 en comentarios recién bloqueados y redirecciones externas
     */
    protected function resolverRedireccionDenuncia(Comentario $model, bool $esAdmin, int $userId)
    {
        $fallback = ['/negocio/view', 'id_negocio' => $model->id_negocio];

        if ((int) $model->bloqueado === 1 && !$esAdmin && (int) $model->id_usuario !== $userId) {
            return $this->redirect($fallback);
        }

        $referrer = (string) $this->request->referrer;
        $hostInfo = (string) $this->request->hostInfo;
        if ($referrer !== '' && $hostInfo !== '' && strpos($referrer, $hostInfo . '/') === 0) {
            return $this->redirect($referrer);
        }

        return $this->redirect($fallback);
    }

    protected function findModel($id_comentario)
    {
        $model = Comentario::findOne(['id_comentario' => $id_comentario]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esAutor = ($usuario !== null && (int) $model->id_usuario === (int) $usuario->id_usuario);
        $esGestor = ($usuario !== null && $model->negocio !== null && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario);

        if ((int) $model->bloqueado === 1 && !$esAdmin && !$esAutor) {
            throw new NotFoundHttpException(Yii::t('app', 'Este comentario no está disponible.'));
        }

        if ($model->negocio !== null && !(int) $model->negocio->activo && !$esAdmin && !$esGestor && !$esAutor) {
            throw new NotFoundHttpException(Yii::t('app', 'Este comentario no está disponible.'));
        }

        return $model;
    }
}