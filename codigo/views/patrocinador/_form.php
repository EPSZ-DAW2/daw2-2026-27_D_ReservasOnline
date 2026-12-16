<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Patrocinador $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="patrocinador-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'id_patrocinador')->textInput() ?>

    <?= $form->field($model, 'nif_cif')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'razon_social')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'telefono_comercial')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'web_url')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'fecha_alta')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
