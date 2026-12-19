<?php

use app\models\Etiqueta;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\EtiquetaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Etiquetas');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="etiqueta-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create Etiqueta'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id_etiqueta',
            'nombre',
            'descripcion',
            'revisada',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Etiqueta $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id_etiqueta' => $model->id_etiqueta]);
                 }
            ],
        ],
    ]); ?>


</div>
