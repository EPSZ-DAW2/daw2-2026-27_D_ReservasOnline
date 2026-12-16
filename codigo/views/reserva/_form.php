<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Reserva $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="reserva-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'codigo_localizador')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'id_usuario')->textInput() ?>

    <?= $form->field($model, 'id_negocio')->textInput() ?>

    <?= $form->field($model, 'id_servicio')->textInput() ?>

    <?= $form->field($model, 'id_recurso')->textInput() ?>

    <?= $form->field($model, 'fecha_hora_inicio')->textInput() ?>

    <?= $form->field($model, 'fecha_hora_fin')->textInput() ?>

    <?= $form->field($model, 'num_plazas')->textInput() ?>

    <?= $form->field($model, 'idioma_cliente')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'notas_cliente')->textarea(['rows' => 6]) ?>

    <?= $form->field($model, 'estado')->textInput() ?>

    <?= $form->field($model, 'motivo_cancelacion')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'recordatorio_enviado')->textInput() ?>

    <?= $form->field($model, 'registro_usuario')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
