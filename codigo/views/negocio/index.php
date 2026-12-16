<?php

use app\models\Negocio;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\NegocioSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Negocios');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="negocio-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create Negocio'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id_negocio',
            'id_usuario_gestor',
            'id_sector',
            'nombre',
            'slug',
            //'descripcion:ntext',
            //'direccion',
            //'ciudad',
            //'codigo_postal',
            //'telefono',
            //'email_contacto:email',
            //'margen_cancelacion',
            //'activo',
            //'fecha_creacion',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Negocio $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id_negocio' => $model->id_negocio]);
                 }
            ],
        ],
    ]); ?>


</div>
