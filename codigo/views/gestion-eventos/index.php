<?php

declare(strict_types=1);

use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Gestión de Eventos y Aforo';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ro-admin-card">
    <div class="ro-admin-header">
        <h1 class="h4 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('+ Nuevo evento', ['create'], ['class' => 'btn btn-primary btn-sm']) ?>
    </div>

    <?= Html::beginForm(['index'], 'get', ['class' => 'row g-2 mb-3']) ?>
        <div class="col-md-4"><?= Html::textInput('q', $q, ['class' => 'form-control form-control-sm', 'placeholder' => 'Buscar por título...']) ?></div>
        <div class="col-md-3"><?= Html::dropDownList('id_negocio', $idNegocio, $ubicaciones, ['prompt' => 'Todas las ubicaciones', 'class' => 'form-select form-select-sm']) ?></div>
        <div class="col-md-2"><?= Html::dropDownList('activo', $estado, ['' => 'Todos', '1' => 'Activos', '0' => 'Cerrados'], ['class' => 'form-select form-select-sm']) ?></div>
        <div class="col-md-3 d-flex gap-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-outline-primary btn-sm flex-grow-1']) ?>
            <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
        </div>
    <?= Html::endForm() ?>

    <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'columns' => [
                'titulo',
                ['label' => 'Ubicación', 'value' => fn($m) => $m->negocio->nombre ?? '-'],
                ['attribute' => 'fecha_inicio', 'format' => ['datetime', 'php:d/m/Y H:i']],
                ['label' => 'Ocupación', 'value' => fn($m) => $m->getPlazasOcupadas() . ' / ' . $m->aforo_total],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn($m) => '<span class="ro-status ' . $m->getEstadoDisponibilidad()[1] . '">' . Html::encode($m->getEstadoDisponibilidad()[0]) . '</span>'],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{view} {asistentes} {update} {cerrar}',
                    'buttons' => [
                        'view' => fn($url, $m) => Html::a('Ver', ['view', 'id' => $m->id_evento], ['class' => 'btn btn-outline-secondary btn-sm me-1']),
                        'asistentes' => fn($url, $m) => Html::a('Asistentes', ['asistentes', 'id' => $m->id_evento], ['class' => 'btn btn-outline-info btn-sm me-1']),
                        'update' => fn($url, $m) => Html::a('Editar', ['update', 'id' => $m->id_evento], ['class' => 'btn btn-outline-primary btn-sm me-1']),
                        'cerrar' => fn($url, $m) => Html::a($m->activo ? 'Cerrar' : 'Reabrir', ['cerrar-inscripciones', 'id' => $m->id_evento], ['class' => 'btn btn-outline-warning btn-sm', 'data-method' => 'post']),
                    ],
                ],
            ],
        ]) ?>
    </div>
</div>
