<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\IncidenciaSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="incidencia-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id_incidencia') ?>

    <?= $form->field($model, 'fecha_hora') ?>

    <?= $form->field($model, 'clase') ?>

    <?= $form->field($model, 'texto') ?>

    <?= $form->field($model, 'id_usuario_origen') ?>

    <?php // echo $form->field($model, 'id_usuario_destino') ?>

    <?php // echo $form->field($model, 'id_negocio') ?>

    <?php // echo $form->field($model, 'id_reserva') ?>

    <?php // echo $form->field($model, 'id_comentario') ?>

    <?php // echo $form->field($model, 'fecha_lectura') ?>

    <?php // echo $form->field($model, 'fecha_aceptacion_moderador') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
