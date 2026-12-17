<?php

namespace app\controllers;

use Yii;
use app\models\Incidencia;
use app\models\IncidenciaSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * IncidenciaController implements the CRUD actions for Incidencia model.
 */
class IncidenciaController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Incidencia models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new IncidenciaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Incidencia model.
     * @param int $id_incidencia Id
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id_incidencia)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_incidencia),
        ]);
    }

    /**
     * Creates a new Incidencia model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Incidencia();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Incidencia model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id_incidencia Id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Incidencia model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id_incidencia Id
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id_incidencia)
    {
        $this->findModel($id_incidencia)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Incidencia model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id_incidencia Id
     * @return Incidencia the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id_incidencia)
    {
        if (($model = Incidencia::findOne(['id_incidencia' => $id_incidencia])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
