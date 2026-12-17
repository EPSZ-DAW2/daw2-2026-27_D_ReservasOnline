<?php

namespace app\controllers;

use Yii;
use app\models\HorarioSemanal;
use app\models\HorarioSemanalSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * HorarioSemanalController implements the CRUD actions for HorarioSemanal model.
 */
class HorarioSemanalController extends Controller
{
    public function init()
    {
        parent::init();
        $this->setViewPath('@app/views/horario');
    }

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
     * Lists all HorarioSemanal models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new HorarioSemanalSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single HorarioSemanal model.
     * @param int $id_horario_semanal Id Horario
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id_horario_semanal)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_horario_semanal),
        ]);
    }

    /**
     * Creates a new HorarioSemanal model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new HorarioSemanal();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id_horario_semanal' => $model->id_horario_semanal]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing HorarioSemanal model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id_horario_semanal Id Horario
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id_horario_semanal)
    {
        $model = $this->findModel($id_horario_semanal);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_horario_semanal' => $model->id_horario_semanal]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing HorarioSemanal model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id_horario_semanal Id Horario
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id_horario_semanal)
    {
        $this->findModel($id_horario_semanal)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the HorarioSemanal model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id_horario_semanal Id Horario
     * @return HorarioSemanal the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id_horario_semanal)
    {
        if (($model = HorarioSemanal::findOne(['id_horario_semanal' => $id_horario_semanal])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
