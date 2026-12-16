<?php

use app\models\Incidencia;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\IncidenciaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Incidencias');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="incidencia-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create Incidencia'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id_incidencia',
            'fecha_hora',
            'clase',
            'texto:ntext',
            'id_usuario_origen',
            //'id_usuario_destino',
            //'id_negocio',
            //'id_reserva',
            //'id_comentario',
            //'fecha_lectura',
            //'fecha_aceptacion_moderador',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Incidencia $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id_incidencia' => $model->id_incidencia]);
                 }
            ],
        ],
    ]); ?>


</div>
