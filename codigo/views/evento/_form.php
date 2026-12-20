<?php

use app\models\Negocio;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Evento $model */
/** @var yii\widgets\ActiveForm $form */
/** @var app\models\Usuario|null $usuario */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();

$negociosQuery = Negocio::find()->orderBy(['nombre' => SORT_ASC]);
if (!$esAdmin && $usuario !== null) {
    $negociosQuery->where(['id_usuario_gestor' => $usuario->id_usuario]);
}
$listaNegocios = ArrayHelper::map($negociosQuery->all(), 'id_negocio', 'nombre');
?>

<div class="evento-form">
    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <?= $form->field($model, 'id_negocio')->dropDownList($listaNegocios, [
                        'prompt' => Yii::t('app', 'Selecciona un establecimiento...'),
                    ])->label(Yii::t('app', 'Establecimiento')) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'titulo')->textInput([
                        'maxlength' => true,
                        'placeholder' => Yii::t('app', 'Nombre del evento'),
                    ])->label(Yii::t('app', 'Título')) ?>
                </div>

                <div class="col-12">
                    <?= $form->field($model, 'descripcion')->textarea([
                        'rows' => 4,
                        'placeholder' => Yii::t('app', 'Describe en qué consiste el evento...'),
                    ])->label(Yii::t('app', 'Descripción')) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'fecha_inicio')->input('datetime-local')->label(Yii::t('app', 'Fecha y hora de inicio')) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'fecha_fin')->input('datetime-local')->label(Yii::t('app', 'Fecha y hora de fin')) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($model, 'aforo_total')->input('number', ['min' => 1])->label(Yii::t('app', 'Aforo total')) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($model, 'precio_entrada')->input('number', [
                        'min' => 0,
                        'step' => '0.01',
                    ])->label(Yii::t('app', 'Precio de entrada (€)')) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($model, 'activo')->dropDownList([
                        1 => Yii::t('app', 'Activo (visible)'),
                        0 => Yii::t('app', 'Inactivo (oculto)'),
                    ])->label(Yii::t('app', 'Estado')) ?>
                </div>

                <div class="col-12">
                    <?= $form->field($model, 'cartel_url')->input('url', [
                        'maxlength' => true,
                        'placeholder' => 'https://...',
                    ])->label(Yii::t('app', 'URL del cartel (opcional)')) ?>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <?= Html::submitButton(Yii::t('app', 'Guardar'), ['class' => 'btn btn-primary']) ?>
                <?= Html::a(
                    Yii::t('app', 'Cancelar'),
                    $model->isNewRecord ? ['index'] : ['view', 'id_evento' => $model->id_evento],
                    ['class' => 'btn btn-outline-secondary']
                ) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>