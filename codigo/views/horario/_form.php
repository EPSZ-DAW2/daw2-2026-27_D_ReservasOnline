<?php
// _form.php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
?>
<div class="horario-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="row g-3">
            <div class="col-md-6"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'id_recurso')->textInput(['type' => 'number', 'min' => 0]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'dia_semana')->dropDownList([
                1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
            ]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'hora_apertura')->textInput(['type' => 'time']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'hora_cierre')->textInput(['type' => 'time']) ?></div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>