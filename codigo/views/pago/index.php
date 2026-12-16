<?php

use app\models\Pago;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\PagoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Pagos');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="pago-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create Pago'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id_pago',
            'id_reserva',
            'metodo_pago',
            'tipo_cobro',
            'importe',
            //'moneda',
            //'referencia_pasarela',
            //'estado_pago',
            //'fecha_hora',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Pago $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id_pago' => $model->id_pago]);
                 }
            ],
        ],
    ]); ?>


</div>
