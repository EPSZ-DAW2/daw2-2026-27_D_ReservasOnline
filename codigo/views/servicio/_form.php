<?php
// _form.php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
?>
<div class="servicio-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="row g-3">
            <div class="col-md-6"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'nombre')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'duracion_minutos')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'precio')->textInput(['type' => 'number', 'min' => 0, 'step' => '0.01']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'importe_fianza')->textInput(['type' => 'number', 'min' => 0, 'step' => '0.01']) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'requiere_fianza')->checkbox() ?></div>
            <div class="col-md-6"><?= $form->field($model, 'activo')->checkbox() ?></div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>