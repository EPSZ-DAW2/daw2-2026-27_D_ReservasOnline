<?php

namespace app\controllers;

use Yii;
use app\models\Log;
use app\models\LogSearch;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Muestra los registros de log a los administradores.
 */
class LogController extends Controller
{
    /**
     * Restringe el acceso a administradores.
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
     * Muestra los registros de log con sus filtros.
     */
    public function actionIndex()
    {
        $searchModel = new LogSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Muestra el detalle de un registro de log.
     */
    public function actionView($id_log)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_log),
        ]);
    }

    /**
     * Busca un registro por su clave primaria o devuelve un 404 si no existe.
     */
    protected function findModel($id_log)
    {
        if (($model = Log::findOne(['id_log' => $id_log])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'El registro de log solicitado no existe.'));
    }
}
