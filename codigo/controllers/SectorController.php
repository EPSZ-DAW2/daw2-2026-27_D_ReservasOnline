<?php

namespace app\controllers;

use Yii;
use app\models\Sector;
use app\models\SectorSearch;
use yii\db\IntegrityException;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * SectorController implements the CRUD actions for Sector model.
 */
class SectorController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => static function ($rule, $action): bool {
                                $usuario = Yii::$app->user->identity;

                                return $usuario !== null && $usuario->esAdministrador();
                            },
                        ],
                    ],
                ],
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
     * Lists all Sector models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new SectorSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Sector model.
     * @param int $id_sector Sector
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id_sector)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_sector),
        ]);
    }

    /**
     * Creates a new Sector model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Sector();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id_sector' => $model->id_sector]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Sector model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id_sector Sector
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id_sector)
    {
        $model = $this->findModel($id_sector);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_sector' => $model->id_sector]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Sector model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id_sector Sector
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id_sector)
    {
        $sector = $this->findModel($id_sector);

        // No se puede borrar un sector que todavía usa algún negocio.
        if ($sector->getNegocios()->exists()) {
            Yii::$app->session->setFlash(
                'warning',
                Yii::t('app', 'No se puede eliminar el sector porque tiene negocios asociados.'),
            );

            return $this->redirect(['index']);
        }

        // Tampoco se puede borrar un sector que tenga subsectores.
        if ($sector->getSectoresHijos()->exists()) {
            Yii::$app->session->setFlash(
                'warning',
                Yii::t('app', 'No se puede eliminar el sector porque tiene subsectores asociados.'),
            );

            return $this->redirect(['index']);
        }

        try {
            // Si la base de datos impide la eliminación por otra restriccion, mostramos un mensaje de error.
            if ($sector->delete() === false) {
                Yii::$app->session->setFlash(
                    'error',
                    Yii::t('app', 'No se pudo eliminar el sector.'),
                );

                return $this->redirect(['index']);
            }
        } catch (IntegrityException $exception) {
            Yii::$app->session->setFlash(
                'warning',
                Yii::t('app', 'No se puede eliminar el sector porque tiene registros asociados.'),
            );

            return $this->redirect(['index']);
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the Sector model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id_sector Sector
     * @return Sector the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id_sector)
    {
        if (($model = Sector::findOne(['id_sector' => $id_sector])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
