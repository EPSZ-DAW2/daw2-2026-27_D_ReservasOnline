<?php
// _form.php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="reserva-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="row g-3">
            <?php if ($esAdmin): ?>
                <div class="col-md-4"><?= $form->field($model, 'id_usuario')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <?php endif; ?>
            <div class="col-md-4"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'id_servicio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'id_recurso')->textInput(['type' => 'number', 'min' => 0]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'fecha_hora_inicio')->textInput(['placeholder' => 'YYYY-MM-DD HH:MM:SS']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'fecha_hora_fin')->textInput(['placeholder' => 'YYYY-MM-DD HH:MM:SS']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'num_plazas')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-12"><?= $form->field($model, 'notas_cliente')->textarea(['rows' => 3]) ?></div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar reserva'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>