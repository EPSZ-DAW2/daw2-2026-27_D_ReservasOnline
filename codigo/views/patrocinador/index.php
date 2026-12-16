<?php

use app\models\Patrocinador;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\PatrocinadorSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Patrocinadors');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="patrocinador-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create Patrocinador'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id_patrocinador',
            'nif_cif',
            'razon_social',
            'telefono_comercial',
            'web_url:url',
            //'fecha_alta',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Patrocinador $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id_patrocinador' => $model->id_patrocinador]);
                 }
            ],
        ],
    ]); ?>


</div>
