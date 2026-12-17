<?php

namespace app\controllers;

use Yii;
use app\models\Negocio;
use app\models\NegocioSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * NegocioController implements the CRUD actions for Negocio model.
 */
class NegocioController extends Controller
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
     * Lists all Negocio models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new NegocioSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Negocio model.
     * @param int $id_negocio Negocio
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id_negocio)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_negocio),
        ]);
    }

    /**
     * Creates a new Negocio model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Negocio();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Negocio model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id_negocio Negocio
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id_negocio)
    {
        $model = $this->findModel($id_negocio);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Negocio model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id_negocio Negocio
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id_negocio)
    {
        $this->findModel($id_negocio)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Negocio model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id_negocio Negocio
     * @return Negocio the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id_negocio)
    {
        if (($model = Negocio::findOne(['id_negocio' => $id_negocio])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
