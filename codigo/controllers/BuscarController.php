<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\BuscadorForm;
use app\models\Negocio;
use app\models\Sector;
use yii\web\Controller;

class BuscarController extends Controller
{
    public function actionIndex(): string
    {
        $model = new BuscadorForm();
        $model->load(Yii::$app->request->queryParams);

        Yii::$app->session->set('w5_ultimo_filtro_buscar', Yii::$app->request->url);

        return $this->render('index', [
            'model' => $model,
            'dataProvider' => $model->buscar(),
            'sectores' => Sector::getListaDesplegable(),
            'ubicaciones' => Negocio::find()->select(['nombre', 'id_negocio'])->where(['activo' => 1])->indexBy('id_negocio')->orderBy('nombre')->column(),
        ]);
    }
}
