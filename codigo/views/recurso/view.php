<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Recurso $model */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Recursos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$serviciosNombres = array_map(static fn($s) => $s->nombre, $model->servicios ?? []);
?>
<div class="recurso-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($model->nombre) ?></h1>
                <?php if ($model->negocio !== null): ?>
                    <small class="text-secondary"><?= Html::encode($model->negocio->nombre) ?></small>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(Yii::t('app', 'Volver'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_recurso' => $model->id_recurso], ['class' => 'btn btn-primary btn-sm']) ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_recurso' => $model->id_recurso], [
                    'class' => 'btn btn-danger btn-sm',
                    'data' => [
                        'method' => 'post',
                        'confirm' => Yii::t('app', '¿Eliminar este recurso?'),
                    ],
                ]) ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <span class="bubble-badge"><?= Yii::t('app', 'Capacidad: {n} plazas', ['n' => (int) $model->capacidad]) ?></span>
                <?php if ((int) $model->activo === 1): ?>
                    <span class="badge bg-info"><?= Yii::t('app', 'Activo') ?></span>
                <?php else: ?>
                    <span class="badge bg-secondary"><?= Yii::t('app', 'Inactivo') ?></span>
                <?php endif; ?>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Establecimiento'),
                        'value' => $model->negocio->nombre ?? Yii::t('app', 'No indicado'),
                    ],
                    [
                        'attribute' => 'descripcion',
                        'format' => 'ntext',
                    ],
                    [
                        'label' => Yii::t('app', 'Servicios asociados'),
                        'value' => !empty($serviciosNombres) ? implode(', ', $serviciosNombres) : Yii::t('app', 'Ninguno'),
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>