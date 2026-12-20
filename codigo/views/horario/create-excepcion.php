<?php
// create-excepcion.php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = Yii::t('app', 'Nueva excepción de calendario');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Horarios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="horario-create-excepcion">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>
            <div class="row g-3">
                <div class="col-md-6"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'fecha')->textInput(['type' => 'date']) ?></div>
                <div class="col-12"><?= $form->field($model, 'cerrado')->checkbox() ?></div>
                <div class="col-md-6"><?= $form->field($model, 'hora_apertura_especial')->textInput(['type' => 'time']) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'hora_cierre_especial')->textInput(['type' => 'time']) ?></div>
                <div class="col-12"><?= $form->field($model, 'motivo')->textInput(['maxlength' => true]) ?></div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <?= Html::submitButton(Yii::t('app', 'Guardar excepción'), ['class' => 'btn btn-primary']) ?>
                <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>