<?php

declare(strict_types=1);

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Iniciar sesión';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="ro-admin-card">
            <h1 class="h3 fw-bold mb-1">Iniciar sesión</h1>
            <p class="text-body-secondary small mb-4">Accede con tu correo electrónico y contraseña para inscribirte a eventos o gestionar tu negocio (G5).</p>

            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
                <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'placeholder' => 'correo@ejemplo.com']) ?>
                <?= $form->field($model, 'password')->passwordInput(['placeholder' => 'Contraseña']) ?>
                <?= $form->field($model, 'rememberMe')->checkbox() ?>

                <div class="d-grid mt-3">
                    <?= Html::submitButton('Entrar', ['class' => 'btn btn-primary']) ?>
                </div>
            <?php ActiveForm::end(); ?>

            <hr class="my-3">
            <div class="small text-body-secondary">
                <strong>Usuarios de prueba (BD inicial):</strong><br>
                Gestor: <code>javier@gmail.com</code> / <code>gestor</code><br>
                Cliente: <code>laura@gmail.com</code> / <code>Laura</code>
            </div>
        </div>
    </div>
</div>
