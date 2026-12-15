<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Negocio;
use app\models\Servicio;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class UbicacionesController extends Controller
{
    public function actionIndex(): string
    {
        $q = trim((string)Yii::$app->request->get('q', ''));
        $letra = strtoupper(trim((string)Yii::$app->request->get('letra', '')));
        $perPage = Yii::$app->request->get('perPage', 10);

        Yii::$app->session->set('w5_ultimo_filtro_ubicaciones', Yii::$app->request->url);

        $query = Negocio::find()->with(['sector', 'serviciosActivos'])->where(['activo' => 1]);
        if ($q !== '') {
            $query->andWhere(['or', ['like', 'nombre', $q], ['like', 'ciudad', $q], ['like', 'descripcion', $q]]);
        }
        if (preg_match('/^[A-Z]$/', $letra)) {
            $query->andWhere(['like', 'nombre', $letra . '%', false]);
        }

        $pagination = ($perPage === 'all') ? false : ['pageSize' => in_array((int)$perPage, [10,25,50,75,100], true) ? (int)$perPage : 10];
        $dataProvider = new ActiveDataProvider(['query' => $query->orderBy('nombre'), 'pagination' => $pagination]);

        return $this->render('index', compact('dataProvider', 'q', 'letra', 'perPage'));
    }

    public function actionVer(int $id): string
    {
        $negocio = Negocio::find()->with(['sector', 'horarios', 'serviciosActivos', 'eventos'])->where(['id_negocio' => $id, 'activo' => 1])->one();
        if (!$negocio) {
            throw new NotFoundHttpException('Ubicación no encontrada.');
        }
        $volverUrl = Yii::$app->session->get('w5_ultimo_filtro_ubicaciones', ['/ubicaciones/index']);
        return $this->render('ver', compact('negocio', 'volverUrl'));
    }

    public function actionServicios(int $id): string
    {
        $negocio = Negocio::findOne(['id_negocio' => $id, 'activo' => 1]);
        if (!$negocio) {
            throw new NotFoundHttpException('Ubicación no encontrada.');
        }

        $q = trim((string)Yii::$app->request->get('q', ''));
        $precioMax = Yii::$app->request->get('precio_max', '');

        $query = Servicio::find()->with('recursos')->where(['id_negocio' => $id, 'activo' => 1]);
        if ($q !== '') {
            $query->andWhere(['or', ['like', 'nombre', $q], ['like', 'descripcion', $q]]);
        }
        if ($precioMax !== '' && is_numeric($precioMax)) {
            $query->andWhere(['<=', 'precio', (float)$precioMax]);
        }

        $dataProvider = new ActiveDataProvider(['query' => $query->orderBy('nombre'), 'pagination' => ['pageSize' => 10]]);
        return $this->render('servicios', compact('negocio', 'dataProvider', 'q', 'precioMax'));
    }
}
