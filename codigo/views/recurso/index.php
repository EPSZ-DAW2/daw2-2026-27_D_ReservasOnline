<?php

use app\models\Recurso;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\RecursoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Recursos');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="recurso-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create Recurso'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id_recurso',
            'id_negocio',
            'nombre',
            'tipo',
            'capacidad',
            'descripcion',
            'activo',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Recurso $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id_recurso' => $model->id_recurso]);
                 }
            ],
        ],
    ]); ?>


</div>
