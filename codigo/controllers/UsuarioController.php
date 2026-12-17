<?php

namespace app\controllers;

use Yii;
use app\models\Usuario;
use app\models\UsuarioSearch;
use yii\db\IntegrityException;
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
                            // Solo el administrador gestiona el listado completo, altas internas y bajas
                            'actions' => ['index', 'create', 'delete'],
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

    public function actionRegistro()
    {
        $model = new Usuario();
        $model->rol = Usuario::ROL_CLIENTE;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Usuario']) && is_array($post['Usuario'])) {
                unset($post['Usuario']['id_usuario'], $post['Usuario']['fecha_creacion']);
            }

            if ($model->load($post)) {
                $rolesPermitidos = [
                    Usuario::ROL_CLIENTE,
                    Usuario::ROL_GESTOR,
                    Usuario::ROL_PATROCINADOR,
                ];
                if (!in_array($model->rol, $rolesPermitidos, true)) {
                    $model->rol = Usuario::ROL_CLIENTE;
                }

                $esValido = $model->validate();
                if (trim((string) $model->password) === '' && !$model->hasErrors('password')) {
                    $model->addError('password', Yii::t('app', 'La contraseña no puede estar vacía.'));
                    $esValido = false;
                }

                if ($esValido && $model->save(false)) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Cuenta creada correctamente. Ya puedes iniciar sesión.'));
                    return $this->redirect(['/site/login']);
                }

                $model->password = '';
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('registro', [
            'model' => $model,
        ]);
    }

    public function actionCreate()
    {
        $model = new Usuario();

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Usuario']) && is_array($post['Usuario'])) {
                unset($post['Usuario']['id_usuario'], $post['Usuario']['fecha_creacion']);
            }

            if ($model->load($post)) {
                $esValido = $model->validate();
                if (trim((string) $model->password) === '' && !$model->hasErrors('password')) {
                    $model->addError('password', Yii::t('app', 'La contraseña no puede estar vacía.'));
                    $esValido = false;
                }

                if ($esValido && $model->save(false)) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Usuario creado correctamente.'));
                    return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
                }

                $model->password = '';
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
        $esAdmin = $usuarioActual->esAdministrador();

        $rolOriginal = $model->rol;
        $passwordOriginal = $model->password;
        $fechaCreacionOriginal = $model->fecha_creacion;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Usuario']) && is_array($post['Usuario'])) {
                unset($post['Usuario']['id_usuario'], $post['Usuario']['fecha_creacion']);
            }

            if ($model->load($post)) {
                $model->fecha_creacion = $fechaCreacionOriginal;

                // Si se deja el campo vacío al editar, conservar la contraseña actual
                if (trim((string) $model->password) === '') {
                    $model->password = $passwordOriginal;
                }

                $evitarAutodegradacion = false;
                if (!$esAdmin) {
                    $model->rol = $rolOriginal;
                } elseif ((int) $model->id_usuario === (int) $usuarioActual->id_usuario && $model->rol !== Usuario::ROL_ADMIN) {
                    $model->rol = $rolOriginal;
                    $evitarAutodegradacion = true;
                }

                $esValido = $model->validate();
                if ($evitarAutodegradacion) {
                    $model->addError('rol', Yii::t('app', 'No puedes quitarte el rol de administrador a tu propia cuenta.'));
                    $esValido = false;
                }

                if ($esValido && $model->save(false)) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Perfil actualizado correctamente.'));
                    return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
                }

                $model->password = '';
            }
        } else {
            // Evita imprimir la contraseña actual en el HTML del formulario
            $model->password = '';
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_usuario)
    {
        $model = $this->findModel($id_usuario);

        if ((int) $model->id_usuario === (int) Yii::$app->user->id) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes eliminar tu propia cuenta de administrador.'));
            return $this->redirect(['index']);
        }

        try {
            $model->delete();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Usuario eliminado correctamente.'));
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar el usuario porque tiene negocios, reservas o entradas de eventos asociadas.')
            );
            return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
        }

        return $this->redirect(['index']);
    }

    protected function findModel($id_usuario)
    {
        $model = Usuario::findOne(['id_usuario' => $id_usuario]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El usuario solicitado no existe.'));
        }

        $usuarioActual = Yii::$app->user->identity;
        $esPropio = ($usuarioActual !== null && (int) $model->id_usuario === (int) $usuarioActual->id_usuario);
        $esAdmin = ($usuarioActual !== null && $usuarioActual->esAdministrador());

        if (!$esPropio && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este perfil.'));
        }

        return $model;
    }
}