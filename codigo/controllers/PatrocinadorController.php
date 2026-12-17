<?php

namespace app\controllers;

use Yii;
use app\models\Patrocinador;
use app\models\PatrocinadorSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * PatrocinadorController implements the CRUD actions for Patrocinador model.
 */
class PatrocinadorController extends Controller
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
     * Lists all Patrocinador models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new PatrocinadorSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Patrocinador model.
     * @param int $id_patrocinador Usuario
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id_patrocinador)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_patrocinador),
        ]);
    }

    /**
     * Creates a new Patrocinador model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Patrocinador();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Patrocinador model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id_patrocinador Usuario
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id_patrocinador)
    {
        $model = $this->findModel($id_patrocinador);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Patrocinador model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id_patrocinador Usuario
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id_patrocinador)
    {
        $this->findModel($id_patrocinador)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Patrocinador model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id_patrocinador Usuario
     * @return Patrocinador the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id_patrocinador)
    {
        if (($model = Patrocinador::findOne(['id_patrocinador' => $id_patrocinador])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
