<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\HorarioSemanalSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="horario-semanal-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id_horario_semanal') ?>

    <?= $form->field($model, 'id_negocio') ?>

    <?= $form->field($model, 'id_recurso') ?>

    <?= $form->field($model, 'dia_semana') ?>

    <?= $form->field($model, 'hora_apertura') ?>

    <?php // echo $form->field($model, 'hora_cierre') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
