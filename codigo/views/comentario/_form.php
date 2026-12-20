<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Comentario $model */
/** @var yii\widgets\ActiveForm $form */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esRespuesta = $model->scenario === \app\models\Comentario::SCENARIO_RESPONDER;
?>
<div class="comentario-form card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <?php if ($esAdmin && !$esRespuesta): ?>
            <div class="row g-3">
                <div class="col-md-4"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'id_reserva')->textInput(['type' => 'number', 'min' => 1]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'id_usuario')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            </div>
            <?= $form->field($model, 'id_comentario_padre')->textInput(['type' => 'number', 'min' => 1]) ?>
        <?php endif; ?>

        <?php if (!$esRespuesta): ?>
            <?= $form->field($model, 'puntuacion')->dropDownList([
                5 => '5 - Excelente',
                4 => '4 - Muy bueno',
                3 => '3 - Correcto',
                2 => '2 - Mejorable',
                1 => '1 - Malo',
            ], ['prompt' => Yii::t('app', 'Selecciona una puntuación')]) ?>
        <?php endif; ?>

        <?= $form->field($model, 'texto')->textarea(['rows' => 4]) ?>

        <?php if ($esAdmin): ?>
            <div class="row g-3">
                <div class="col-md-6"><?= $form->field($model, 'num_denuncias')->textInput(['type' => 'number', 'min' => 0]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'bloqueado')->dropDownList([0 => 'Visible', 1 => 'Bloqueado']) ?></div>
            </div>
        <?php endif; ?>

        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>