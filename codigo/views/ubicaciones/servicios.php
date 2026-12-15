<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Servicios de ' . $negocio->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Ubicaciones', 'url' => ['/ubicaciones/index']];
$this->params['breadcrumbs'][] = ['label' => $negocio->nombre, 'url' => ['/ubicaciones/ver', 'id' => $negocio->id_negocio]];
$this->params['breadcrumbs'][] = 'Servicios';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
    <?= Html::a('&larr; Volver a la ubicación', ['/ubicaciones/ver', 'id' => $negocio->id_negocio], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
</div>

<div class="ro-search-panel">
    <?= Html::beginForm(['/ubicaciones/servicios', 'id' => $negocio->id_negocio], 'get', ['class' => 'row g-2 align-items-end']) ?>
        <div class="col-md-6">
            <label class="form-label">Buscar servicio</label>
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Nombre o descripción...']) ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Precio máximo (€)</label>
            <?= Html::input('number', 'precio_max', $precioMax, ['step' => '0.5', 'min' => 0, 'class' => 'form-control']) ?>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary flex-grow-1']) ?>
            <?= Html::a('Limpiar', ['/ubicaciones/servicios', 'id' => $negocio->id_negocio], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    <?= Html::endForm() ?>
</div>

<div class="row row-cols-1 row-cols-md-2 g-4">
    <?php foreach ($dataProvider->getModels() as $s): ?>
        <div class="col">
            <article class="ro-card">
                <div class="ro-card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h2 class="h5 fw-bold mb-0"><?= Html::encode($s->nombre) ?></h2>
                        <span class="ro-status ro-status-disponible">Disponible</span>
                    </div>
                    <p class="small text-body-secondary mb-2">Duración: <?= (int)$s->duracion_minutos ?> min · Aforo máx.: <?= $s->getAforoMaximo() ?></p>
                    <p class="small flex-grow-1"><?= Html::encode((string)$s->descripcion) ?></p>
                    <?php if ($s->requiere_fianza): ?>
                        <div class="small text-warning-emphasis">Requiere fianza de <?= number_format((float)$s->importe_fianza, 2, ',', '.') ?> €</div>
                    <?php endif; ?>
                </div>
                <div class="ro-card-footer">
                    <strong class="fs-5 text-primary"><?= number_format((float)$s->precio, 2, ',', '.') ?> €</strong>
                    <?= Html::a('Ver ubicación / Reservar', ['/ubicaciones/ver', 'id' => $negocio->id_negocio], ['class' => 'btn btn-primary btn-sm']) ?>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($dataProvider->getTotalCount() === 0): ?>
    <div class="alert alert-info mt-3">No se encontraron servicios con esos filtros.</div>
<?php endif; ?>
