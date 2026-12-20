<?php
// registro.php (solo invitados)
use app\models\Usuario;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = Yii::t('app', 'Registro de cuenta');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-registro row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3"><?= Html::encode($this->title) ?></h1>
                <?php $form = ActiveForm::begin(); ?>
                    <?= $form->field($model, 'username')->textInput(['maxlength' => true]) ?>
                    <?= $form->field($model, 'email')->textInput(['type' => 'email', 'maxlength' => true]) ?>
                    <?= $form->field($model, 'rol')->dropDownList([
                        Usuario::ROL_CLIENTE => 'Cliente',
                        Usuario::ROL_GESTOR => 'Gestor de negocio',
                        Usuario::ROL_PATROCINADOR => 'Patrocinador',
                    ]) ?>
                    <?= $form->field($model, 'password1')->passwordInput() ?>
                    <?= $form->field($model, 'password2')->passwordInput() ?>
                    <div class="d-grid gap-2 mt-3">
                        <?= Html::submitButton(Yii::t('app', 'Crear cuenta'), ['class' => 'btn btn-primary']) ?>
                        <?= Html::a(Yii::t('app', 'Ya tengo cuenta'), ['/site/login'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                    </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>