<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\HorarioSemanal $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="horario-semanal-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'id_negocio')->textInput() ?>

    <?= $form->field($model, 'id_recurso')->textInput() ?>

    <?= $form->field($model, 'dia_semana')->textInput() ?>

    <?= $form->field($model, 'hora_apertura')->textInput() ?>

    <?= $form->field($model, 'hora_cierre')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
