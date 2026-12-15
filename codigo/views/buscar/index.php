<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Buscador de Reservas';
$this->params['breadcrumbs'][] = $this->title;
$avanzadoAbierto = $model->id_sector !== '' || $model->ciudad !== '' || $model->id_negocio !== ''
    || $model->fecha !== '' || $model->hora !== '' || $model->personas !== ''
    || $model->precio_min !== '' || $model->precio_max !== '' || (int)$model->solo_disponibles === 1;
?>
<section class="ro-hero">
    <h1>Buscador de Servicios, Ubicaciones y Eventos</h1>
    <p>Encuentra disponibilidad en restaurantes, salones, talleres y eventos online.</p>
</section>

<div class="ro-search-panel">
    <?= Html::beginForm(['/buscar/index'], 'get') ?>
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label" for="q">Búsqueda rápida</label>
            <?= Html::textInput('q', $model->q, ['id' => 'q', 'class' => 'form-control', 'placeholder' => 'Servicio, empresa, ciudad o evento...']) ?>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="tipo">Mostrar</label>
            <?= Html::dropDownList('tipo', $model->tipo, ['todos' => 'Todo', 'servicios' => 'Servicios', 'ubicaciones' => 'Ubicaciones', 'eventos' => 'Eventos'], ['id' => 'tipo', 'class' => 'form-select']) ?>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <?= Html::submitButton('Buscar', ['class' => 'btn btn-primary flex-grow-1']) ?>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#filtros-avanzados">Avanzada</button>
            <?php if ($model->tieneFiltrosActivos()): ?>
                <?= Html::a('Limpiar', ['/buscar/index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="collapse <?= $avanzadoAbierto ? 'show' : '' ?> mt-3 pt-3 border-top" id="filtros-avanzados">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Sector</label>
                <?= Html::dropDownList('id_sector', $model->id_sector, $sectores, ['prompt' => 'Todos los sectores', 'class' => 'form-select']) ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Ubicación / Negocio</label>
                <?= Html::dropDownList('id_negocio', $model->id_negocio, $ubicaciones, ['prompt' => 'Todas', 'class' => 'form-select']) ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Ciudad</label>
                <?= Html::textInput('ciudad', $model->ciudad, ['class' => 'form-control', 'placeholder' => 'Ej. A Coruña']) ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Fecha (eventos)</label>
                <?= Html::input('date', 'fecha', $model->fecha, ['class' => 'form-control']) ?>
            </div>
            <div class="col-md-2">
                <label class="form-label">Hora desde</label>
                <?= Html::input('time', 'hora', $model->hora, ['class' => 'form-control']) ?>
            </div>
            <div class="col-md-2">
                <label class="form-label">Personas / Aforo</label>
                <?= Html::input('number', 'personas', $model->personas, ['min' => 1, 'class' => 'form-control']) ?>
            </div>
            <div class="col-md-2">
                <label class="form-label">Precio mín. (€)</label>
                <?= Html::input('number', 'precio_min', $model->precio_min, ['step' => '0.5', 'min' => 0, 'class' => 'form-control']) ?>
            </div>
            <div class="col-md-2">
                <label class="form-label">Precio máx. (€)</label>
                <?= Html::input('number', 'precio_max', $model->precio_max, ['step' => '0.5', 'min' => 0, 'class' => 'form-control']) ?>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-2">
                    <?= Html::checkbox('solo_disponibles', (bool)$model->solo_disponibles, ['id' => 'solo_disp', 'class' => 'form-check-input']) ?>
                    <label class="form-check-label" for="solo_disp">Solo eventos con plazas disponibles</label>
                </div>
            </div>
        </div>
    </div>
    <?= Html::endForm() ?>
</div>

<?php if ($chips = $model->getFiltrosActivosResumen()): ?>
    <div class="ro-filter-chips">
        <span class="small fw-semibold">Filtros activos:</span>
        <?php foreach ($chips as $k => $v): ?>
            <span class="ro-filter-chip"><strong><?= Html::encode($k) ?>:</strong> <?= Html::encode($v) ?></span>
        <?php endforeach; ?>
        <?= Html::a('Quitar todos', ['/buscar/index'], ['class' => 'btn btn-link btn-sm text-danger p-0 ms-1']) ?>
    </div>
<?php endif; ?>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
    <?php foreach ($dataProvider->getModels() as $item): ?>
        <?php $m = $item['modelo']; ?>
        <div class="col">
            <article class="ro-card">
                <div class="ro-card-body">
                    <?php if ($item['tipo'] === 'servicio'): ?>
                        <span class="badge text-bg-info align-self-start mb-2">Servicio</span>
                        <h2 class="h5 fw-bold mb-1"><?= Html::encode($m->nombre) ?></h2>
                        <p class="small text-body-secondary mb-2"><?= Html::encode($m->negocio->nombre ?? '') ?> · <?= (int)$m->duracion_minutos ?> min</p>
                        <p class="small flex-grow-1"><?= Html::encode(mb_strimwidth((string)$m->descripcion, 0, 100, '...')) ?></p>
                        <div class="fw-bold text-primary"><?= number_format((float)$m->precio, 2, ',', '.') ?> €</div>
                    <?php elseif ($item['tipo'] === 'ubicacion'): ?>
                        <span class="badge text-bg-primary align-self-start mb-2">Ubicación</span>
                        <h2 class="h5 fw-bold mb-1"><?= Html::encode($m->nombre) ?></h2>
                        <p class="small text-body-secondary mb-2"><?= Html::encode($m->ciudad) ?> · <?= Html::encode($m->sector->nombre ?? '') ?></p>
                        <p class="small flex-grow-1"><?= Html::encode(mb_strimwidth((string)$m->descripcion, 0, 100, '...')) ?></p>
                    <?php else: ?>
                        <?php [$txtEstado, $clsEstado] = $m->getEstadoDisponibilidad(); ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge text-bg-success">Evento</span>
                            <span class="ro-status <?= $clsEstado ?>"><?= Html::encode($txtEstado) ?></span>
                        </div>
                        <h2 class="h5 fw-bold mb-1"><?= Html::encode($m->titulo) ?></h2>
                        <p class="small text-body-secondary mb-2"><?= date('d/m/Y H:i', strtotime($m->fecha_inicio)) ?> · <?= Html::encode($m->negocio->nombre ?? '') ?></p>
                        <div class="fw-bold text-primary mt-auto"><?= (float)$m->precio_entrada > 0 ? number_format((float)$m->precio_entrada, 2, ',', '.') . ' €' : 'Gratuito' ?></div>
                    <?php endif; ?>
                </div>
                <div class="ro-card-footer">
                    <?php if ($item['tipo'] === 'servicio'): ?>
                        <?= Html::a('Ver ubicación', ['/ubicaciones/ver', 'id' => $m->id_negocio], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        <?= Html::a('Servicios', ['/ubicaciones/servicios', 'id' => $m->id_negocio], ['class' => 'btn btn-primary btn-sm']) ?>
                    <?php elseif ($item['tipo'] === 'ubicacion'): ?>
                        <?= Html::a('Ficha', ['/ubicaciones/ver', 'id' => $m->id_negocio], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        <?= Html::a('Servicios', ['/ubicaciones/servicios', 'id' => $m->id_negocio], ['class' => 'btn btn-primary btn-sm']) ?>
                    <?php else: ?>
                        <?= Html::a('Ver evento e inscribirse', ['/eventos/ver', 'id' => $m->id_evento], ['class' => 'btn btn-primary btn-sm w-100']) ?>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($dataProvider->getTotalCount() === 0): ?>
    <div class="alert alert-info mt-3">No se encontraron resultados con los criterios actuales.</div>
<?php endif; ?>

<?= $this->render('/shared/_paginador_barra', ['dataProvider' => $dataProvider, 'perPage' => $model->perPage]) ?>
