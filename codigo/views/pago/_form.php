<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Pago $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="pago-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'id_reserva')->textInput() ?>

    <?= $form->field($model, 'metodo_pago')->dropDownList([ 'tarjeta' => 'Tarjeta', 'paypal' => 'Paypal', 'otro' => 'Otro', ], ['prompt' => '']) ?>

    <?= $form->field($model, 'tipo_cobro')->dropDownList([ 'total' => 'Total', 'fianza' => 'Fianza', ], ['prompt' => '']) ?>

    <?= $form->field($model, 'importe')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'moneda')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'referencia_pasarela')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'estado_pago')->dropDownList([ 'pendiente' => 'Pendiente', 'pagado' => 'Pagado', 'reembolsado_parcial' => 'Reembolsado parcial', 'reembolsado_total' => 'Reembolsado total', 'fallido' => 'Fallido', ], ['prompt' => '']) ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
