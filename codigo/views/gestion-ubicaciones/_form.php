<?php

declare(strict_types=1);

use app\models\Sector;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$sectores = Sector::getListaDesplegable();
?>
<div class="ro-admin-card">
    <?php $form = ActiveForm::begin(); ?>
    <div class="row g-3">
        <div class="col-md-6"><?= $form->field($model, 'nombre')->textInput(['data-slug-source' => '#negocio-slug']) ?></div>
        <div class="col-md-6"><?= $form->field($model, 'slug')->textInput() ?></div>
        <div class="col-md-4"><?= $form->field($model, 'id_sector')->dropDownList($sectores, ['prompt' => 'Seleccione sector']) ?></div>
        <div class="col-md-4"><?= $form->field($model, 'ciudad')->textInput() ?></div>
        <div class="col-md-4"><?= $form->field($model, 'codigo_postal')->textInput() ?></div>
        <div class="col-md-6"><?= $form->field($model, 'direccion')->textInput() ?></div>
        <div class="col-md-3"><?= $form->field($model, 'telefono')->textInput() ?></div>
        <div class="col-md-3"><?= $form->field($model, 'email_contacto')->input('email') ?></div>
        <div class="col-12"><?= $form->field($model, 'descripcion')->textarea(['rows' => 3]) ?></div>
        <div class="col-md-4"><?= $form->field($model, 'margen_cancelacion')->input('number', ['min' => 0]) ?></div>
        <div class="col-md-4 d-flex align-items-center pt-3"><?= $form->field($model, 'activo')->checkbox() ?></div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <?= Html::submitButton('Guardar ubicación', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
