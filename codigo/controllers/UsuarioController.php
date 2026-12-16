<?php

namespace app\controllers;

use Yii;
use app\models\Usuario;
use app\models\UsuarioSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class UsuarioController extends Controller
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
                            // Solo invitados (?) pueden darse de alta mediante registro público
                            'actions' => ['registro'],
                            'allow' => true,
                            'roles' => ['?'],
                        ],
                        [
                            // Cualquier usuario autenticado (@) puede ver y editar su propio perfil
                            'actions' => ['perfil', 'view', 'update'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo el administrador gestiona el listado completo, altas internas, bloqueos y bajas
                            'actions' => ['index', 'create', 'delete', 'toggle-bloqueo'],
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
                        'toggle-bloqueo' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new UsuarioSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Acceso directo al perfil del usuario conectado
     */
    public function actionPerfil()
    {
        return $this->redirect(['view', 'id_usuario' => Yii::$app->user->id]);
    }

    public function actionView($id_usuario)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_usuario),
        ]);
    }

    /**
     * Registro público para visitantes (?)
     */
    public function actionRegistro()
    {
        $model = new Usuario();
        $model->rol = 'cliente';

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Nunca permitir elegir 'administrador' en el registro público
            if (!in_array($model->rol, ['cliente', 'gestor', 'patrocinador'], true)) {
                $model->rol = 'cliente';
            }
            if ($model->hasAttribute('bloqueado')) {
                $model->bloqueado = 0;
            }

            $this->aplicarHashPassword($model, true);

            if (!$model->hasErrors() && $model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Cuenta creada correctamente. Ya puedes iniciar sesión.'));
                return $this->redirect(['/site/login']);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('registro', [
            'model' => $model,
        ]);
    }

    /**
     * Alta manual de usuario desde administración
     */
    public function actionCreate()
    {
        $model = new Usuario();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->aplicarHashPassword($model, true);

            if (!$model->hasErrors() && $model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Usuario creado correctamente.'));
                return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_usuario)
    {
        $model = $this->findModel($id_usuario);
        $usuarioActual = Yii::$app->user->identity;

        // Guardar valores sensibles antes de cargar el POST
        $rolOriginal = $model->rol;
        $bloqueadoOriginal = $model->hasAttribute('bloqueado') ? $model->bloqueado : null;
        $hashOriginal = $model->password_hash;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Evitar que un usuario no administrador cambie su propio rol o estado de bloqueo
            if (!$usuarioActual->esAdministrador()) {
                $model->rol = $rolOriginal;
                if ($bloqueadoOriginal !== null) {
                    $model->bloqueado = $bloqueadoOriginal;
                }
            }

            // Restaurar el hash original antes de evaluar si se ha introducido una nueva clave
            $model->password_hash = $hashOriginal;
            $this->aplicarHashPassword($model, false);

            if (!$model->hasErrors() && $model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Perfil actualizado correctamente.'));
                return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Bloquear o desbloquear una cuenta de usuario (solo Admin)
     */
    public function actionToggleBloqueo($id_usuario)
    {
        $model = $this->findModel($id_usuario);

        if ((int)$model->id_usuario === (int)Yii::$app->user->id) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes bloquear tu propia cuenta de administrador.'));
            return $this->redirect(['index']);
        }

        if ($model->hasAttribute('bloqueado')) {
            $model->bloqueado = $model->bloqueado ? 0 : 1;
            $model->save(false, ['bloqueado']);
            $msg = $model->bloqueado
                ? Yii::t('app', 'Usuario bloqueado correctamente.')
                : Yii::t('app', 'Usuario desbloqueado correctamente.');
            Yii::$app->session->setFlash('info', $msg);
        }

        return $this->redirect(['index']);
    }

    public function actionDelete($id_usuario)
    {
        $model = $this->findModel($id_usuario);

        if ((int)$model->id_usuario === (int)Yii::$app->user->id) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes eliminar tu propia cuenta de administrador.'));
            return $this->redirect(['index']);
        }

        $model->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Usuario eliminado correctamente.'));

        return $this->redirect(['index']);
    }

    /**
     * Cifra la contraseña usando el atributo virtual $password (o $password_hash si el formulario lo usa directo)
     */
    protected function aplicarHashPassword(Usuario $model, bool $obligatoria)
    {
        $clavePlana = '';
        if ($model->canGetProperty('password') && !empty($model->password)) {
            $clavePlana = trim((string) $model->password);
        } elseif (!empty($_POST['Usuario']['password_hash'])) {
            $clavePlana = trim((string) $_POST['Usuario']['password_hash']);
        }

        if ($clavePlana !== '') {
            $model->password_hash = Yii::$app->security->generatePasswordHash($clavePlana);
            if ($model->hasAttribute('auth_key') && empty($model->auth_key)) {
                $model->auth_key = Yii::$app->security->generateRandomString();
            }
        } elseif ($obligatoria) {
            $campoError = $model->canGetProperty('password') ? 'password' : 'password_hash';
            $model->addError($campoError, Yii::t('app', 'La contraseña no puede estar vacía.'));
        }
    }

    protected function findModel($id_usuario)
    {
        $model = Usuario::findOne(['id_usuario' => $id_usuario]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El usuario solicitado no existe.'));
        }

        $usuarioActual = Yii::$app->user->identity;
        $esPropio = ($usuarioActual !== null && (int)$model->id_usuario === (int)$usuarioActual->id_usuario);
        $esAdmin = ($usuarioActual !== null && $usuarioActual->esAdministrador());

        if (!$esPropio && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este perfil.'));
        }

        return $model;
    }
}