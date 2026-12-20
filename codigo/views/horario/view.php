<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = Yii::t('app', 'Franja horaria #{id}', ['id' => $model->id_horario_semanal]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Horarios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="horario-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_horario_semanal' => $model->id_horario_semanal], ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_horario_semanal' => $model->id_horario_semanal], [
                'class' => 'btn btn-danger',
                'data' => ['confirm' => Yii::t('app', '¿Eliminar esta franja?'), 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => ['id_horario_semanal', 'id_negocio', 'id_recurso', 'dia_semana', 'hora_apertura', 'hora_cierre'],
            ]) ?>
        </div>
    </div>
</div>