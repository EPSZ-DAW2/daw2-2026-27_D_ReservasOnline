<?php

namespace app\controllers;

use Yii;
use app\models\Configuracion;
use app\models\ConfiguracionSearch;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * ConfiguracionController implements the CRUD actions for Configuracion model.
 */
class ConfiguracionController extends Controller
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
            ]
        );
    }

    /**
     * Lists all Configuracion models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ConfiguracionSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Configuracion model.
     * @param int $id_configuracion Id
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id_configuracion)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_configuracion),
        ]);
    }

    /**
     * Creates a new Configuracion model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Configuracion();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id_configuracion' => $model->id_configuracion]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Configuracion model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id_configuracion Id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id_configuracion)
    {
        $model = $this->findModel($id_configuracion);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_configuracion' => $model->id_configuracion]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Finds the Configuracion model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id_configuracion Id
     * @return Configuracion the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id_configuracion)
    {
        if (($model = Configuracion::findOne(['id_configuracion' => $id_configuracion])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
