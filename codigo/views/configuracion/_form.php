<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Configuracion $model */
?>
<div class="configuracion-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <?= $form->field($model, 'clave')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'valor')->textarea(['rows' => 3]) ?>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>