<?php
// _form.php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="patrocinador-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="row g-3">
            <?php if ($esAdmin && $model->isNewRecord): ?>
                <div class="col-md-4"><?= $form->field($model, 'id_patrocinador')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <?php endif; ?>
            <div class="col-md-6"><?= $form->field($model, 'razon_social')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'nif_cif')->textInput(['maxlength' => true]) ?></div>
            <div class="col-12"><?= $form->field($model, 'web_url')->textInput(['maxlength' => true, 'placeholder' => 'https://...']) ?></div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>