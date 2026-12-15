<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = $model->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Eventos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ro-admin-card">
    <div class="ro-admin-header">
        <h1 class="h4 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a('Asistentes (' . $model->getPlazasOcupadas() . '/' . $model->aforo_total . ')', ['asistentes', 'id' => $model->id_evento], ['class' => 'btn btn-outline-info btn-sm']) ?>
            <?= Html::a('Ficha pública', ['/eventos/ver', 'id' => $model->id_evento], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            <?= Html::a('Editar', ['update', 'id' => $model->id_evento], ['class' => 'btn btn-primary btn-sm']) ?>
        </div>
    </div>

    <?= DetailView::widget([
        'model' => $model,
        'options' => ['class' => 'table table-bordered align-middle mb-0'],
        'attributes' => [
            'id_evento',
            'titulo',
            'slug',
            ['label' => 'Ubicación', 'value' => $model->negocio->nombre ?? '-'],
            ['attribute' => 'fecha_inicio', 'format' => ['datetime', 'php:d/m/Y H:i']],
            ['attribute' => 'fecha_fin', 'format' => ['datetime', 'php:d/m/Y H:i']],
            ['label' => 'Aforo / Ocupación', 'value' => $model->getPlazasOcupadas() . ' ocupadas / ' . $model->aforo_total . ' totales (' . $model->getPlazasDisponibles() . ' libres)'],
            ['label' => 'Precio', 'value' => number_format((float)$model->precio_entrada, 2, ',', '.') . ' €'],
            ['label' => 'Estado', 'value' => $model->getEstadoDisponibilidad()[0]],
            'cartel_url',
            'descripcion:ntext',
        ],
    ]) ?>
</div>
