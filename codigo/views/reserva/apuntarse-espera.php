<?php
// apuntarse-espera.php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = Yii::t('app', 'Apuntarse a lista de espera');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reservas'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="reserva-apuntarse-espera">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>
            <div class="row g-3">
                <div class="col-md-6"><?= $form->field($model, 'id_negocio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'id_servicio')->textInput(['type' => 'number', 'min' => 1]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'fecha_deseada')->textInput(['type' => 'date']) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'franja_horaria')->textInput(['placeholder' => '21:00-22:30']) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'num_plazas')->textInput(['type' => 'number', 'min' => 1]) ?></div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <?= Html::submitButton(Yii::t('app', 'Apuntarme'), ['class' => 'btn btn-primary']) ?>
                <?= Html::a(Yii::t('app', 'Cancelar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>