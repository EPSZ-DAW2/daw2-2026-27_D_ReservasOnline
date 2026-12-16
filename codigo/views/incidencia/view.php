<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Incidencia $model */

$this->title = $model->id_incidencia;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Incidencias'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="incidencia-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Update'), ['update', 'id_incidencia' => $model->id_incidencia], ['class' => 'btn btn-primary']) ?>
        <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id_incidencia' => $model->id_incidencia], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => Yii::t('app', 'Are you sure you want to delete this item?'),
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id_incidencia',
            'fecha_hora',
            'clase',
            'texto:ntext',
            'id_usuario_origen',
            'id_usuario_destino',
            'id_negocio',
            'id_reserva',
            'id_comentario',
            'fecha_lectura',
            'fecha_aceptacion_moderador',
        ],
    ]) ?>

</div>
