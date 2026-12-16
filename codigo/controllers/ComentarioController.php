<?php

namespace app\controllers;

use Yii;
use app\models\Comentario;
use app\models\ComentarioSearch;
use app\models\Reserva;
use app\models\Incidencia;
use app\models\Configuracion;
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
                            // Usuarios registrados pueden publicar reseña (si tienen reserva completada) y denunciar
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
     * Publicar valoración y comentario vinculados a una reserva completada
     */
    public function actionCreate($id_reserva = null)
    {
        $usuario = Yii::$app->user->identity;
        $model = new Comentario();

        if ($id_reserva !== null) {
            $reserva = Reserva::findOne($id_reserva);
            if ($reserva === null) {
                throw new NotFoundHttpException(Yii::t('app', 'La reserva indicada no existe.'));
            }

            // 1. Verificar que la reserva pertenece al usuario y está completada (estado = 2)
            if ($reserva->id_usuario !== $usuario->id_usuario && !$usuario->esAdministrador()) {
                throw new ForbiddenHttpException(Yii::t('app', 'No puedes valorar una reserva que no es tuya.'));
            }
            if ((int)$reserva->estado !== 2 && !$usuario->esAdministrador()) {
                throw new ForbiddenHttpException(Yii::t('app', 'Solo puedes valorar reservas ya completadas.'));
            }

            // 2. Evitar doble valoración sobre la misma reserva
            $yaValorada = Comentario::find()
                ->where(['id_reserva' => $reserva->id_reserva, 'id_comentario_padre' => null])
                ->exists();
            if ($yaValorada) {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Ya has publicado una valoración para esta reserva.'));
                return $this->redirect(['/reserva/view', 'id_reserva' => $reserva->id_reserva]);
            }

            $model->id_reserva = $reserva->id_reserva;
            $model->id_negocio = $reserva->id_negocio;
            $model->id_usuario = $usuario->id_usuario;
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Forzar valores de seguridad para evitar manipulación en el formulario
            if (!$usuario->esAdministrador()) {
                $model->id_usuario = $usuario->id_usuario;
                $model->id_comentario_padre = null;
            }
            // Sanitizar HTML para evitar XSS
            $model->texto = HtmlPurifier::process($model->texto);

            if ($model->save()) {
                // Actualizar contadores acumulados de valoración en el negocio
                if ($model->puntuacion !== null && $model->negocio !== null) {
                    $model->negocio->updateCounters([
                        'valoracion_suma' => (int)$model->puntuacion,
                        'valoracion_votos' => 1,
                    ]);
                }

                Yii::$app->session->setFlash('success', Yii::t('app', 'Gracias por publicar tu valoración.'));
                return $this->redirect(['/negocio/view', 'id_negocio' => $model->id_negocio]);
            }
        } else {
            $model->loadDefaultValues();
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

        // Comprobar que el gestor es dueño del negocio comentado
        if ($padre->negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'Solo el propietario del negocio puede responder a este comentario.'));
        }

        $respuesta = new Comentario();
        $respuesta->id_negocio = $padre->id_negocio;
        $respuesta->id_reserva = $padre->id_reserva;
        $respuesta->id_usuario = $usuario->id_usuario;
        $respuesta->id_comentario_padre = $padre->id_comentario;
        $respuesta->puntuacion = null; // Las respuestas no llevan estrellas

        if ($this->request->isPost && $respuesta->load($this->request->post())) {
            $respuesta->texto = HtmlPurifier::process($respuesta->texto);
            if ($respuesta->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Respuesta publicada correctamente.'));
                return $this->redirect(['/negocio/view', 'id_negocio' => $padre->id_negocio]);
            }
        }

        return $this->render('create', [
            'model' => $respuesta,
        ]);
    }

    /**
     * Denunciar un comentario y bloquearlo automáticamente si supera el umbral
     */
    public function actionDenunciar($id_comentario)
    {
        $model = $this->findModel($id_comentario);

        if ($model->num_denuncias === 0) {
            $model->fecha_primera_denuncia = date('Y-m-d H:i:s');
        }
        $model->num_denuncias += 1;

        // Leer umbral desde tabla configuracion (por defecto 5)
        $cfg = Configuracion::findOne(['variable' => 'numero_denuncias_bloqueo']);
        $umbral = $cfg !== null ? (int)$cfg->valor : 5;

        if ($model->num_denuncias >= $umbral && !$model->bloqueado) {
            $model->bloqueado = 1;
            $model->motivo_bloqueo = Yii::t('app', 'Bloqueado automáticamente al alcanzar {n} denuncias.', ['n' => $umbral]);

            // Descontar su puntuación de la media del negocio mientras esté bloqueado
            if ($model->puntuacion !== null && $model->negocio !== null && $model->negocio->valoracion_votos > 0) {
                $model->negocio->updateCounters([
                    'valoracion_suma' => -(int)$model->puntuacion,
                    'valoracion_votos' => -1,
                ]);
            }

            // Generar incidencia de clase 'D' (Denuncia) en cola de moderación
            $incidencia = new Incidencia();
            $incidencia->clase = 'D';
            $incidencia->texto = Yii::t('app', 'Comentario #{id} bloqueado por acumulación de denuncias.', ['id' => $model->id_comentario]);
            $incidencia->id_usuario_origen = Yii::$app->user->id;
            $incidencia->id_negocio = $model->id_negocio;
            $incidencia->id_comentario = $model->id_comentario;
            $incidencia->save(false);
        }

        $model->save(false, ['num_denuncias', 'fecha_primera_denuncia', 'bloqueado', 'motivo_bloqueo']);
        Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada.'));

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    public function actionUpdate($id_comentario)
    {
        $model = $this->findModel($id_comentario);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->texto = HtmlPurifier::process($model->texto);
            if ($model->save()) {
                return $this->redirect(['view', 'id_comentario' => $model->id_comentario]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_comentario)
    {
        $model = $this->findModel($id_comentario);

        // Si era una valoración activa, descontarla de los acumulados del negocio antes de borrar
        if (!$model->bloqueado && $model->puntuacion !== null && $model->negocio !== null && $model->negocio->valoracion_votos > 0) {
            $model->negocio->updateCounters([
                'valoracion_suma' => -(int)$model->puntuacion,
                'valoracion_votos' => -1,
            ]);
        }

        $model->delete();

        return $this->redirect(['index']);
    }

    protected function findModel($id_comentario)
    {
        $model = Comentario::findOne(['id_comentario' => $id_comentario]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        // Si el comentario está bloqueado, solo el administrador o su autor pueden verlo
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esAutor = ($usuario !== null && $model->id_usuario === $usuario->id_usuario);

        if ($model->bloqueado && !$esAdmin && !$esAutor) {
            throw new NotFoundHttpException(Yii::t('app', 'Este comentario no está disponible.'));
        }

        return $model;
    }
}