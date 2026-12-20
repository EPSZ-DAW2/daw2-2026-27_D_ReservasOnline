<?php
// view.php
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Recursos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="recurso-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_recurso' => $model->id_recurso], ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_recurso' => $model->id_recurso], [
                'class' => 'btn btn-danger',
                'data' => ['confirm' => Yii::t('app', '¿Eliminar este recurso?'), 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => ['id_recurso', 'id_negocio', 'nombre', 'tipo', 'capacidad', 'activo:boolean'],
            ]) ?>
        </div>
    </div>
</div>