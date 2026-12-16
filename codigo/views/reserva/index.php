<?php

use app\models\Reserva;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\ReservaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Reservas');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="reserva-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create Reserva'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id_reserva',
            'codigo_localizador',
            'id_usuario',
            'id_negocio',
            'id_servicio',
            //'id_recurso',
            //'fecha_hora_inicio',
            //'fecha_hora_fin',
            //'num_plazas',
            //'idioma_cliente',
            //'notas_cliente:ntext',
            //'estado',
            //'fecha_cancelacion',
            //'motivo_cancelacion',
            //'recordatorio_enviado',
            //'registro_usuario',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Reserva $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id_reserva' => $model->id_reserva]);
                 }
            ],
        ],
    ]); ?>


</div>
