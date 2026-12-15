<?php

declare(strict_types=1);

use app\models\Negocio;
use app\models\Usuario;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var Usuario $u */
$u = Yii::$app->user->identity;
$ubicaciones = Negocio::getListaDesplegable($u->isAdmin() ? null : (int)$u->id_usuario);
?>
<div class="ro-admin-card">
    <?php $form = ActiveForm::begin(); ?>
    <div class="row g-3">
        <div class="col-md-6"><?= $form->field($model, 'titulo')->textInput(['data-slug-source' => '#evento-slug']) ?></div>
        <div class="col-md-6"><?= $form->field($model, 'slug')->textInput() ?></div>
        <div class="col-md-4"><?= $form->field($model, 'id_negocio')->dropDownList($ubicaciones, ['prompt' => 'Seleccione ubicación']) ?></div>
        <div class="col-md-4"><?= $form->field($model, 'fecha_inicio')->input('datetime-local', ['value' => $model->fecha_inicio ? date('Y-m-d\TH:i', strtotime((string)$model->fecha_inicio)) : '']) ?></div>
        <div class="col-md-4"><?= $form->field($model, 'fecha_fin')->input('datetime-local', ['value' => $model->fecha_fin ? date('Y-m-d\TH:i', strtotime((string)$model->fecha_fin)) : '']) ?></div>
        <div class="col-md-3"><?= $form->field($model, 'aforo_total')->input('number', ['min' => 1]) ?></div>
        <div class="col-md-3"><?= $form->field($model, 'precio_entrada')->input('number', ['step' => '0.5', 'min' => 0]) ?></div>
        <div class="col-md-6"><?= $form->field($model, 'cartel_url')->textInput(['placeholder' => '/img/eventos/cartel.jpg']) ?></div>
        <div class="col-12"><?= $form->field($model, 'descripcion')->textarea(['rows' => 3]) ?></div>
        <div class="col-12"><?= $form->field($model, 'activo')->checkbox() ?></div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <?= Html::submitButton('Guardar evento', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
