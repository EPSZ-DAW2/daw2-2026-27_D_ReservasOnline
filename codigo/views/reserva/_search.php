<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\ReservaSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="reserva-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id_reserva') ?>

    <?= $form->field($model, 'codigo_localizador') ?>

    <?= $form->field($model, 'id_usuario') ?>

    <?= $form->field($model, 'id_negocio') ?>

    <?= $form->field($model, 'id_servicio') ?>

    <?php // echo $form->field($model, 'id_recurso') ?>

    <?php // echo $form->field($model, 'fecha_hora_inicio') ?>

    <?php // echo $form->field($model, 'fecha_hora_fin') ?>

    <?php // echo $form->field($model, 'num_plazas') ?>

    <?php // echo $form->field($model, 'idioma_cliente') ?>

    <?php // echo $form->field($model, 'notas_cliente') ?>

    <?php // echo $form->field($model, 'estado') ?>

    <?php // echo $form->field($model, 'fecha_cancelacion') ?>

    <?php // echo $form->field($model, 'motivo_cancelacion') ?>

    <?php // echo $form->field($model, 'recordatorio_enviado') ?>

    <?php // echo $form->field($model, 'registro_usuario') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
