<?php

namespace app\controllers;

use Yii;
use app\models\Recurso;
use app\models\RecursoSearch;
use app\models\Negocio;
use app\models\Servicio;
use yii\db\IntegrityException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class RecursoController extends Controller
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
                            'actions' => ['index', 'view', 'create', 'update', 'delete'],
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
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new RecursoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView(int $id_recurso)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_recurso),
        ]);
    }

    public function actionCreate()
    {
        $model = new Recurso();
        $model->loadDefaultValues();
        $usuario = Yii::$app->user->identity;

        if (!$usuario->esAdministrador()) {
            $negocioPropio = Negocio::findOne(['id_usuario_gestor' => (int) $usuario->id_usuario]);
            if ($negocioPropio !== null) {
                $model->id_negocio = $negocioPropio->id_negocio;
            }
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $esValido = $model->validate();
            $autorizado = $this->verificarNegocioYServicios($model);

            if ($esValido && $autorizado && $model->save(false)) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Recurso creado correctamente.'));
                return $this->redirect(['view', 'id_recurso' => $model->id_recurso]);
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id_recurso)
    {
        $model = $this->findModel($id_recurso);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $esValido = $model->validate();
            $autorizado = $this->verificarNegocioYServicios($model);

            if ($esValido && $autorizado && $model->save(false)) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Recurso actualizado correctamente.'));
                return $this->redirect(['view', 'id_recurso' => $model->id_recurso]);
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_recurso)
    {
        $model = $this->findModel($id_recurso);

        try {
            if ($model->delete() !== false) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Recurso eliminado correctamente.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el recurso.'));
                return $this->redirect(['view', 'id_recurso' => $model->id_recurso]);
            }
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar el recurso porque tiene reservas u horarios asociados. Puedes desactivarlo en su lugar.')
            );
            return $this->redirect(['view', 'id_recurso' => $model->id_recurso]);
        }

        return $this->redirect(['index']);
    }

    protected function verificarNegocioYServicios(Recurso $model): bool
    {
        if ($model->hasErrors('id_negocio')) {
            return false;
        }

        $usuario = Yii::$app->user->identity;
        $negocio = Negocio::findOne((int) $model->id_negocio);

        if ($negocio === null) {
            return false;
        }
        if ((int) $negocio->id_usuario_gestor !== (int) $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No puedes asignar recursos a un negocio que no es tuyo.'));
        }

        if ($model->hasErrors('servicios_ids')) {
            return false;
        }

        if (!empty($model->servicios_ids) && is_array($model->servicios_ids)) {
            $ids = array_values(array_unique(array_map('intval', $model->servicios_ids)));
            $serviciosAjenos = Servicio::find()
                ->where(['id_servicio' => $ids])
                ->andWhere(['!=', 'id_negocio', (int) $model->id_negocio])
                ->exists();

            if ($serviciosAjenos) {
                throw new ForbiddenHttpException(Yii::t('app', 'Has seleccionado servicios que no pertenecen a este establecimiento.'));
            }
        }

        return true;
    }

    protected function findModel(int $id_recurso): Recurso
    {
        $model = Recurso::find()
            ->with(['negocio', 'servicios'])
            ->where(['id_recurso' => $id_recurso])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El recurso solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario !== null && $usuario->esAdministrador();
        $esPropietario = $usuario !== null
            && $model->negocio !== null
            && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este recurso.'));
        }

        return $model;
    }
}