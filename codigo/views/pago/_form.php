<?php
// _form.php
use app\models\Pago;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="pago-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="row g-3">
            <div class="col-md-6">
                <?= $form->field($model, 'id_reserva')->textInput(['type' => 'number', 'min' => 0, 'readonly' => !$esAdmin]) ?>
            </div>
            <div class="col-md-6">
                <?= $form->field($model, 'metodo_pago')->dropDownList(Pago::optsMetodoPago()) ?>
            </div>
            <div class="col-md-4">
                <?= $form->field($model, 'tipo_cobro')->textInput(['readonly' => !$esAdmin]) ?>
            </div>
            <div class="col-md-4">
                <?= $form->field($model, 'importe')->textInput(['type' => 'number', 'min' => 0, 'step' => '0.01', 'readonly' => !$esAdmin]) ?>
            </div>
            <div class="col-md-4">
                <?= $form->field($model, 'moneda')->textInput(['maxlength' => 3, 'readonly' => !$esAdmin]) ?>
            </div>
            <?php if ($esAdmin): ?>
                <div class="col-md-6"><?= $form->field($model, 'referencia_pasarela')->textInput(['maxlength' => true]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'estado_pago')->textInput(['maxlength' => true]) ?></div>
            <?php endif; ?>
        </div>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton($esAdmin ? Yii::t('app', 'Guardar') : Yii::t('app', 'Pagar ahora'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>