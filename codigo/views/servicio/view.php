<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Servicio $model */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Servicios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="servicio-view">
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
                <?= Html::a(
                    Yii::t('app', 'Nueva reserva'),
                    ['/reserva/create', 'id_negocio' => $model->id_negocio, 'id_servicio' => $model->id_servicio],
                    ['class' => 'btn btn-primary btn-sm']
                ) ?>
                <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_servicio' => $model->id_servicio], ['class' => 'btn btn-warning btn-sm']) ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_servicio' => $model->id_servicio], [
                    'class' => 'btn btn-danger btn-sm',
                    'data' => [
                        'method' => 'post',
                        'confirm' => Yii::t('app', '¿Eliminar este servicio?'),
                    ],
                ]) ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <span class="bubble-badge">
                    <?= Yii::t('app', '{p} €', ['p' => Yii::$app->formatter->asDecimal((float) $model->precio, 2)]) ?>
                </span>
                <?php if (!empty($model->duracion_minutos)): ?>
                    <span class="badge bg-info"><?= Yii::t('app', '{m} min', ['m' => (int) $model->duracion_minutos]) ?></span>
                <?php endif; ?>
                <?php if ((int) $model->activo !== 1): ?>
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
                        'attribute' => 'duracion_minutos',
                        'value' => $model->duracion_minutos ? Yii::t('app', '{m} minutos', ['m' => (int) $model->duracion_minutos]) : null,
                    ],
                    [
                        'attribute' => 'precio',
                        'format' => ['decimal', 2],
                    ],
                    [
                        'label' => Yii::t('app', 'Fianza'),
                        'value' => !empty($model->requiere_fianza)
                            ? Yii::t('app', '{f} €', ['f' => Yii::$app->formatter->asDecimal((float) $model->importe_fianza, 2)])
                            : Yii::t('app', 'No requiere fianza'),
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>