<?php
// _form.php
use app\models\Usuario;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$usuarioActual = Yii::$app->user->identity;
$esAdmin = $usuarioActual && $usuarioActual->esAdministrador();
?>
<div class="usuario-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="row g-3">
            <div class="col-md-6"><?= $form->field($model, 'username')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'apellidos')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'email')->textInput(['type' => 'email', 'maxlength' => true]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'telefono')->textInput(['type' => 'tel', 'maxlength' => true]) ?></div>
            <?php if ($esAdmin): ?>
                <div class="col-md-4"><?= $form->field($model, 'rol')->dropDownList([
                    Usuario::ROL_CLIENTE => 'Cliente',
                    Usuario::ROL_GESTOR => 'Gestor',
                    Usuario::ROL_PATROCINADOR => 'Patrocinador',
                    Usuario::ROL_ADMIN => 'Administrador',
                ]) ?></div>
            <?php endif; ?>
            <div class="col-md-4"><?= $form->field($model, 'password1')->passwordInput() ?></div>
            <div class="col-md-4"><?= $form->field($model, 'password2')->passwordInput() ?></div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['perfil'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>