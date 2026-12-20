<?php
// _form.php
use app\models\Incidencia;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="incidencia-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <?= $form->field($model, 'clase')->dropDownList([
            Incidencia::CLASE_CONSULTA => 'Consulta',
            Incidencia::CLASE_DENUNCIA => 'Denuncia',
        ]) ?>
        <?= $form->field($model, 'texto')->textarea(['rows' => 5]) ?>
        <div class="row g-3">
            <div class="col-md-4"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'id_reserva')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'id_comentario')->textInput(['type' => 'number', 'min' => 1]) ?></div>
        </div>
        <?php if ($esAdmin): ?>
            <div class="row g-3 mt-1">
                <div class="col-md-6"><?= $form->field($model, 'id_usuario_origen')->textInput(['type' => 'number', 'min' => 1]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'id_usuario_destino')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            </div>
        <?php endif; ?>
        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Enviar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>