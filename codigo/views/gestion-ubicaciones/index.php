<?php

declare(strict_types=1);

use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Gestión de Ubicaciones / Proveedores';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ro-admin-card">
    <div class="ro-admin-header">
        <h1 class="h4 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('+ Nueva ubicación', ['create'], ['class' => 'btn btn-primary btn-sm']) ?>
    </div>

    <?= Html::beginForm(['index'], 'get', ['class' => 'row g-2 mb-3']) ?>
        <div class="col-md-6"><?= Html::textInput('q', $q, ['class' => 'form-control form-control-sm', 'placeholder' => 'Buscar por nombre o ciudad...']) ?></div>
        <div class="col-md-3"><?= Html::dropDownList('activo', $estado, ['' => 'Todos los estados', '1' => 'Activas', '0' => 'Ocultas'], ['class' => 'form-select form-select-sm']) ?></div>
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
                'id_negocio',
                'nombre',
                ['attribute' => 'id_sector', 'value' => fn($m) => $m->sector->nombre ?? '-'],
                'ciudad',
                ['attribute' => 'activo', 'format' => 'raw', 'value' => fn($m) => $m->activo ? '<span class="badge text-bg-success">Visible</span>' : '<span class="badge text-bg-secondary">Oculta</span>'],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{view} {update} {delete}',
                    'buttons' => [
                        'view' => fn($url) => Html::a('Ver', $url, ['class' => 'btn btn-outline-secondary btn-sm me-1']),
                        'update' => fn($url) => Html::a('Editar', $url, ['class' => 'btn btn-outline-primary btn-sm me-1']),
                        'delete' => fn($url) => Html::a('Eliminar', $url, ['class' => 'btn btn-outline-danger btn-sm', 'data-method' => 'post', 'data-confirm' => '¿Seguro que deseas eliminar esta ubicación?']),
                    ],
                ],
            ],
        ]) ?>
    </div>
</div>
