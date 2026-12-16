<?php

namespace app\controllers;

use Yii;
use app\models\Negocio;
use app\models\NegocioSearch;
use app\models\Seguimiento;
use app\models\Incidencia;
use app\models\Configuracion;
use yii\web\Controller;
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
                            // Invitados (?) y usuarios logueados (@) pueden explorar y ver fichas
                            'actions' => ['index', 'view'],
                            'allow' => true,
                            'roles' => ['?', '@'],
                        ],
                        [
                            // Cualquier usuario registrado puede seguir o denunciar un negocio
                            'actions' => ['seguir', 'denunciar'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo gestores y administradores crean, editan o eliminan negocios
                            'actions' => ['create', 'update', 'delete'],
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

    public function actionView($id_negocio)
    {
        $model = $this->findModel($id_negocio);

        // Comprobar si el usuario actual sigue este negocio para pintar el botón en la vista
        $siguiendo = false;
        if (!Yii::$app->user->isGuest) {
            $siguiendo = Seguimiento::find()
                ->where([
                    'id_usuario' => Yii::$app->user->id,
                    'id_negocio' => $model->id_negocio,
                ])
                ->exists();
        }

        return $this->render('view', [
            'model' => $model,
            'siguiendo' => $siguiendo,
        ]);
    }

    public function actionCreate()
    {
        $model = new Negocio();
        $usuario = Yii::$app->user->identity;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Forzar propietario y estado inicial si no es administrador
            if (!$usuario->esAdministrador()) {
                $model->id_usuario_gestor = $usuario->id_usuario;
                $model->bloqueado_admin = 0;
            } elseif (empty($model->id_usuario_gestor)) {
                $model->id_usuario_gestor = $usuario->id_usuario;
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Establecimiento creado correctamente.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $this->verificarPropietario($model);
        $usuario = Yii::$app->user->identity;

        // Guardar valores protegidos antes de cargar el POST
        $propietarioOriginal = $model->id_usuario_gestor;
        $bloqueoOriginal = $model->bloqueado_admin;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Impedir que un gestor cambie el dueño o levante un bloqueo del administrador
            if (!$usuario->esAdministrador()) {
                $model->id_usuario_gestor = $propietarioOriginal;
                $model->bloqueado_admin = $bloqueoOriginal;
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Datos del negocio actualizados.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $this->verificarPropietario($model);

        $model->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Negocio eliminado correctamente.'));

        return $this->redirect(['index']);
    }

    /**
     * Seguir o dejar de seguir un negocio (tabla seguimiento)
     */
    public function actionSeguir($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $userId = Yii::$app->user->id;

        $seguimiento = Seguimiento::findOne([
            'id_usuario' => $userId,
            'id_negocio' => $model->id_negocio,
        ]);

        if ($seguimiento !== null) {
            $seguimiento->delete();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Has dejado de seguir a {nombre}.', ['nombre' => $model->nombre]));
        } else {
            $nuevo = new Seguimiento();
            $nuevo->id_usuario = $userId;
            $nuevo->id_negocio = $model->id_negocio;
            if ($nuevo->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Ahora sigues a {nombre}.', ['nombre' => $model->nombre]));
            }
        }

        return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
    }

    /**
     * Denunciar un negocio y bloquearlo preventivamente si alcanza el umbral
     */
    public function actionDenunciar($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $model->num_denuncias += 1;

        $cfg = Configuracion::findOne(['variable' => 'numero_denuncias_bloqueo']);
        $umbral = $cfg !== null ? (int) $cfg->valor : 5;

        if ($model->num_denuncias >= $umbral && !$model->bloqueado_admin) {
            $model->bloqueado_admin = 1;

            $incidencia = new Incidencia();
            $incidencia->clase = 'D';
            $incidencia->texto = Yii::t('app', 'Negocio #{id} ("{nombre}") bloqueado por acumulación de denuncias.', [
                'id' => $model->id_negocio,
                'nombre' => $model->nombre,
            ]);
            $incidencia->id_usuario_origen = Yii::$app->user->id;
            $incidencia->id_negocio = $model->id_negocio;
            $incidencia->save(false);
        }

        $model->save(false, ['num_denuncias', 'bloqueado_admin']);
        Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada por un administrador.'));

        return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
    }

    /**
     * Verifica que el usuario logueado es el propietario del negocio o administrador
     */
    protected function verificarPropietario(Negocio $model)
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes iniciar sesión.'));
        }
        if ($model->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para gestionar este establecimiento.'));
        }
    }

    protected function findModel($id_negocio)
    {
        $model = Negocio::findOne(['id_negocio' => $id_negocio]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El establecimiento solicitado no existe.'));
        }

        // Si el negocio está oculto o bloqueado por moderación, solo lo ven su dueño o el administrador
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esPropietario = ($usuario !== null && $model->id_usuario_gestor === $usuario->id_usuario);

        if ((!$model->visible || $model->bloqueado_admin) && !$esAdmin && !$esPropietario) {
            throw new NotFoundHttpException(Yii::t('app', 'Este establecimiento no está disponible actualmente.'));
        }

        return $model;
    }
}