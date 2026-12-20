<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Comentario $model */
/** @var yii\widgets\ActiveForm $form */
/** @var app\models\Usuario|null $usuario */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
?>

<div class="comentario-form">
    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>

            <?php if ($model->id_comentario_padre === null): ?>
                <?= $form->field($model, 'puntuacion')->dropDownList([
                    5 => Yii::t('app', '5 - Excelente'),
                    4 => Yii::t('app', '4 - Muy bueno'),
                    3 => Yii::t('app', '3 - Normal'),
                    2 => Yii::t('app', '2 - Regular'),
                    1 => Yii::t('app', '1 - Malo'),
                ], [
                    'prompt' => Yii::t('app', 'Selecciona una puntuación...'),
                ])->label(Yii::t('app', 'Puntuación')) ?>
            <?php endif; ?>

            <?= $form->field($model, 'texto')->textarea([
                'rows' => 5,
                'placeholder' => Yii::t('app', 'Escribe aquí tu valoración o respuesta...'),
            ])->label(Yii::t('app', 'Comentario')) ?>

            <?php if ($esAdmin): ?>
                <hr class="my-4">
                <h2 class="h6 text-secondary mb-3"><?= Yii::t('app', 'Moderación (solo administradores)') ?></h2>

                <?= $form->field($model, 'bloqueado')->dropDownList([
                    0 => Yii::t('app', 'Visible'),
                    1 => Yii::t('app', 'Bloqueado en revisión'),
                ])->label(Yii::t('app', 'Estado')) ?>

                <?= $form->field($model, 'motivo_bloqueo')->textInput([
                    'maxlength' => true,
                    'placeholder' => Yii::t('app', 'Indica el motivo si bloqueas el comentario'),
                ])->label(Yii::t('app', 'Motivo de bloqueo')) ?>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
                <?= Html::a(
                    Yii::t('app', 'Cancelar'),
                    $model->isNewRecord ? ['index'] : ['view', 'id_comentario' => $model->id_comentario],
                    ['class' => 'btn btn-outline-secondary']
                ) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>