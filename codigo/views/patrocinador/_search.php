<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\PatrocinadorSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="patrocinador-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id_patrocinador') ?>

    <?= $form->field($model, 'nif_cif') ?>

    <?= $form->field($model, 'razon_social') ?>

    <?= $form->field($model, 'telefono_comercial') ?>

    <?= $form->field($model, 'web_url') ?>

    <?php // echo $form->field($model, 'fecha_alta') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
