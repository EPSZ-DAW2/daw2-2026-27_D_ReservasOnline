<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Incidencia $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="incidencia-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'fecha_hora')->textInput() ?>

    <?= $form->field($model, 'clase')->dropDownList([ 'A' => 'A', 'N' => 'N', 'R' => 'R', 'D' => 'D', 'C' => 'C', 'B' => 'B', ], ['prompt' => '']) ?>

    <?= $form->field($model, 'texto')->textarea(['rows' => 6]) ?>

    <?= $form->field($model, 'id_usuario_origen')->textInput() ?>

    <?= $form->field($model, 'id_usuario_destino')->textInput() ?>

    <?= $form->field($model, 'id_negocio')->textInput() ?>

    <?= $form->field($model, 'id_reserva')->textInput() ?>

    <?= $form->field($model, 'id_comentario')->textInput() ?>

    <?= $form->field($model, 'fecha_lectura')->textInput() ?>

    <?= $form->field($model, 'fecha_aceptacion_moderador')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
