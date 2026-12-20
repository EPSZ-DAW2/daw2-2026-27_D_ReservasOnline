<?php
// crear-anuncio.php (reutilizable también como base de editar-anuncio.php)
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = Yii::t('app', 'Crear anuncio');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Patrocinador'), 'url' => ['view', 'id_patrocinador' => $patrocinador->id_patrocinador]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="patrocinador-crear-anuncio">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>
            <div class="row g-3">
                <div class="col-md-8"><?= $form->field($model, 'titulo')->textInput(['maxlength' => true]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'prioridad')->textInput(['type' => 'number', 'min' => 0]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'descripcion')->textInput(['maxlength' => false]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'imagen')->textInput(['maxlength' => false]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 0]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'id_sector')->textInput(['type' => 'number', 'min' => 0]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'id_evento')->textInput(['type' => 'number', 'min' => 0]) ?></div>

                <div class="col-md-6"><?= $form->field($model, 'fecha_inicio')->textInput(['placeholder' => 'YYYY-MM-DD HH:MM:SS']) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'fecha_fin')->textInput(['placeholder' => 'YYYY-MM-DD HH:MM:SS']) ?></div>
                <div class="col-12"><?= $form->field($model, 'visible')->checkbox() ?></div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <?= Html::submitButton(Yii::t('app', 'Guardar anuncio'), ['class' => 'btn btn-primary']) ?>
                <?= Html::a(Yii::t('app', 'Cancelar'), ['view', 'id_patrocinador' => $patrocinador->id_patrocinador], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
