<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\HorarioSemanal $model */

$this->title = $model->id_horario_semanal;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Horario Semanals'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="horario-semanal-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Update'), ['update', 'id_horario_semanal' => $model->id_horario_semanal], ['class' => 'btn btn-primary']) ?>
        <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id_horario_semanal' => $model->id_horario_semanal], [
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
            'id_horario_semanal',
            'id_negocio',
            'id_recurso',
            'dia_semana',
            'hora_apertura',
            'hora_cierre',
        ],
    ]) ?>

</div>
