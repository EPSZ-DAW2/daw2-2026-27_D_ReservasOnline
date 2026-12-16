<?php

namespace app\controllers;

use Yii;
use app\models\Recurso;
use app\models\RecursoSearch;
use app\models\Negocio;
use app\models\Servicio;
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
                            // Solo gestores de negocio y administradores gestionan recursos
                            'actions' => ['index', 'view', 'create', 'update', 'delete'],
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

    public function actionView($id_recurso)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_recurso),
        ]);
    }

    public function actionCreate()
    {
        $model = new Recurso();
        $usuario = Yii::$app->user->identity;

        // Precargar el negocio del gestor conectado si no es administrador
        if (!$usuario->esAdministrador()) {
            $negocioPropio = Negocio::findOne(['id_usuario_gestor' => $usuario->id_usuario]);
            if ($negocioPropio !== null) {
                $model->id_negocio = $negocioPropio->id_negocio;
            }
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarNegocioYServicios($model);

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Recurso creado correctamente.'));
                return $this->redirect(['view', 'id_recurso' => $model->id_recurso]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_recurso)
    {
        $model = $this->findModel($id_recurso);

        // Cargar los servicios actuales del recurso para los checkboxes del formulario
        $model->servicios_ids = $model->getServicios()->select('id_servicio')->column();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarNegocioYServicios($model);

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Recurso actualizado correctamente.'));
                return $this->redirect(['view', 'id_recurso' => $model->id_recurso]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_recurso)
    {
        $this->findModel($id_recurso)->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Recurso eliminado correctamente.'));

        return $this->redirect(['index']);
    }

    /**
     * Comprueba que el negocio pertenece al gestor y que los servicios marcados son de ese negocio
     */
    protected function verificarNegocioYServicios(Recurso $model)
    {
        $usuario = Yii::$app->user->identity;
        $negocio = Negocio::findOne($model->id_negocio);

        if ($negocio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El establecimiento seleccionado no existe.'));
        }
        if ($negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No puedes asignar recursos a un negocio que no es tuyo.'));
        }

        // Evitar manipulación de IDs de servicios de otros establecimientos en el formulario
        if (!empty($model->servicios_ids) && is_array($model->servicios_ids)) {
            $serviciosAjenos = Servicio::find()
                ->where(['id_servicio' => $model->servicios_ids])
                ->andWhere(['!=', 'id_negocio', $model->id_negocio])
                ->exists();

            if ($serviciosAjenos) {
                throw new ForbiddenHttpException(Yii::t('app', 'Has seleccionado servicios que no pertenecen a este establecimiento.'));
            }
        }
    }

    protected function findModel($id_recurso)
    {
        $model = Recurso::findOne(['id_recurso' => $id_recurso]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El recurso solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = ($model->negocio !== null && $model->negocio->id_usuario_gestor === $usuario->id_usuario);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este recurso.'));
        }

        return $model;
    }
}