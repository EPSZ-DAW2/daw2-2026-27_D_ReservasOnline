<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\HorarioSemanal $model */

$this->title = Yii::t('app', 'Update Horario Semanal: {name}', [
    'name' => $model->id_horario_semanal,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Horario Semanals'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_horario_semanal, 'url' => ['view', 'id_horario_semanal' => $model->id_horario_semanal]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="horario-semanal-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
