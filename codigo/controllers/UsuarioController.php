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
                            'actions' => ['registro'],
                            'allow' => true,
                            'roles' => ['?'],
                        ],
                        [
                            'actions' => ['perfil', 'view', 'update'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            'actions' => ['index', 'create', 'delete'],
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
        $model = new Usuario(['scenario' => Usuario::SCENARIO_REGISTRO]);
        $model->loadDefaultValues();
        $model->rol = Usuario::ROL_CLIENTE;

        if ($this->request->isPost) {
            $post = $this->request->post();

            if ($model->load($post)) {
                $rolesPermitidos = [
                    Usuario::ROL_CLIENTE,
                    Usuario::ROL_GESTOR,
                    Usuario::ROL_PATROCINADOR,
                ];
                $postUsuario = $post['Usuario'] ?? null;
                $rolSolicitado = (is_array($postUsuario) && isset($postUsuario['rol']) && is_string($postUsuario['rol']))
                    ? trim($postUsuario['rol'])
                    : '';
                $model->rol = in_array($rolSolicitado, $rolesPermitidos, true)
                    ? $rolSolicitado
                    : Usuario::ROL_CLIENTE;

                try {
                    if ($model->save()) {
                        Yii::$app->session->setFlash('success', Yii::t('app', 'Cuenta creada correctamente. Ya puedes iniciar sesión.'));
                        return $this->redirect(['/site/login']);
                    }
                } catch (IntegrityException $e) {
                    $this->gestionarConflictoIntegridad($model);
                }

                $model->password1 = '';
                $model->password2 = '';
            }
        }

        return $this->render('registro', ['model' => $model]);
    }

    public function actionCreate()
    {
        $model = new Usuario();
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post())) {
            try {
                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Usuario creado correctamente.'));
                    return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
                }
            } catch (IntegrityException $e) {
                $this->gestionarConflictoIntegridad($model);
            }

            $model->password1 = '';
            $model->password2 = '';
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id_usuario)
    {
        $model = $this->findModel($id_usuario);
        $usuarioActual = Yii::$app->user->identity;
        $esAdmin = $usuarioActual->esAdministrador();

        $model->scenario = $esAdmin ? Usuario::SCENARIO_DEFAULT : Usuario::SCENARIO_PERFIL;
        $rolOriginal = $model->rol;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $evitarAutodegradacion = false;
            if ($esAdmin && (int) $model->id_usuario === (int) $usuarioActual->id_usuario && $model->rol !== Usuario::ROL_ADMIN) {
                $model->rol = $rolOriginal;
                $evitarAutodegradacion = true;
            }

            $esValido = $model->validate();
            if ($evitarAutodegradacion) {
                $model->addError('rol', Yii::t('app', 'No puedes quitarte el rol de administrador a tu propia cuenta.'));
                $esValido = false;
            }

            if ($esValido) {
                try {
                    if ($model->save(false)) {
                        Yii::$app->session->setFlash('success', Yii::t('app', 'Perfil actualizado correctamente.'));
                        return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
                    }
                    Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo actualizar el perfil.'));
                } catch (IntegrityException $e) {
                    $this->gestionarConflictoIntegridad($model);
                }
            }

            $model->password1 = '';
            $model->password2 = '';
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_usuario)
    {
        $model = $this->findModel($id_usuario);

        if ((int) $model->id_usuario === (int) Yii::$app->user->id) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes eliminar tu propia cuenta de administrador.'));
            return $this->redirect(['index']);
        }

        try {
            if ($model->delete() !== false) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Usuario eliminado correctamente.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el usuario.'));
                return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
            }
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar el usuario porque tiene negocios, reservas, entradas u otros registros asociados.')
            );
            return $this->redirect(['view', 'id_usuario' => $model->id_usuario]);
        }

        return $this->redirect(['index']);
    }

    protected function gestionarConflictoIntegridad(Usuario $model): void
    {
        if (is_string($model->email) && $model->email !== '') {
            $query = Usuario::find()->where(['email' => $model->email]);
            if (!$model->isNewRecord) {
                $query->andWhere(['!=', 'id_usuario', $model->id_usuario]);
            }
            if ($query->exists()) {
                $model->addError('email', Yii::t('app', 'Este correo electrónico ya está registrado.'));
                return;
            }
        }
        Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo guardar el usuario por un conflicto de datos.'));
    }

    protected function findModel(int $id_usuario): Usuario
    {
        $model = Usuario::findOne($id_usuario);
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