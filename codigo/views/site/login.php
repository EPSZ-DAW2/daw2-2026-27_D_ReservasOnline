<?php
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Iniciar sesión');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-login row justify-content-center">
    <div class="col-lg-8">
        <div class="card overflow-hidden login-split-card">
            <div class="row g-0">
                <div class="col-md-5 login-brand-panel text-white p-4 d-flex flex-column justify-content-center">
                    <h2 class="h4 fw-bold mb-2"><?= Html::encode(Yii::$app->name) ?></h2>
                    <p class="mb-0 opacity-75"><?= Yii::t('app', 'Accede a tus reservas, entradas y gestión de negocio.') ?></p>
                </div>
                <div class="col-md-7 p-4">
                    <h1 class="h4 mb-3"><?= Html::encode($this->title) ?></h1>
                    <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
                        <?= $form->field($model, 'username')->textInput(['autofocus' => true]) ?>
                        <?= $form->field($model, 'password')->passwordInput() ?>
                        <?= $form->field($model, 'rememberMe')->checkbox() ?>
                        <div class="d-grid gap-2 mt-3">
                            <?= Html::submitButton(Yii::t('app', 'Entrar'), ['class' => 'btn login-btn']) ?>
                            <?= Html::a(Yii::t('app', 'Crear una cuenta'), ['/usuario/registro'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                        </div>
                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>
    </div>
</div>