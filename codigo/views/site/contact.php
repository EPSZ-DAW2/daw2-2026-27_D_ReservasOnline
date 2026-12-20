<?php
// contact.php
use yii\bootstrap5\ActiveForm;
use yii\captcha\Captcha;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Contacto');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-contact">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(['id' => 'contact-form']); ?>
                <?= $form->field($model, 'name')->textInput(['autofocus' => true]) ?>
                <?= $form->field($model, 'email') ?>
                <?= $form->field($model, 'subject') ?>
                <?= $form->field($model, 'body')->textarea(['rows' => 5]) ?>
                <?= $form->field($model, 'verifyCode')->widget(Captcha::class) ?>
                <?= Html::submitButton(Yii::t('app', 'Enviar'), ['class' => 'btn btn-primary']) ?>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>