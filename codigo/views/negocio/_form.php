<?php
// _form.php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="negocio-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="row g-3">
            <div class="col-md-6"><?= $form->field($model, 'nombre')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'ciudad')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'direccion')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'id_sector')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-12"><?= $form->field($model, 'descripcion')->textarea(['rows' => 4]) ?></div>
            <?php if ($esAdmin): ?>
                <div class="col-md-6"><?= $form->field($model, 'id_usuario_gestor')->textInput(['type' => 'number', 'min' => 1]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'activo')->dropDownList([1 => 'Activo', 0 => 'Inactivo']) ?></div>
            <?php endif; ?>
        </div>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>