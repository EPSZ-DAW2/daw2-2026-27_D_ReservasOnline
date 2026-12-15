<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Ubicaciones y Proveedores';
$this->params['breadcrumbs'][] = $this->title;
?>
<section class="ro-hero">
    <h1>Directorio de Ubicaciones y Proveedores</h1>
    <p>Explora las empresas disponibles alfabéticamente o filtra por nombre y ciudad.</p>
</section>

<div class="ro-search-panel">
    <?= Html::beginForm(['/ubicaciones/index'], 'get', ['class' => 'row g-2 align-items-end']) ?>
        <div class="col-md-8">
            <label class="form-label" for="u-q">Buscar por nombre, ciudad o descripción</label>
            <?= Html::textInput('q', $q, ['id' => 'u-q', 'class' => 'form-control', 'placeholder' => 'Ej. Clínica, Taller, A Coruña...']) ?>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary flex-grow-1']) ?>
            <?php if ($q !== '' || $letra !== ''): ?>
                <?= Html::a('Quitar filtros', ['/ubicaciones/index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?php endif; ?>
        </div>
    <?= Html::endForm() ?>
</div>

<nav aria-label="Índice alfabético A-Z" class="ro-az-bar">
    <?= Html::a('Todas', ['/ubicaciones/index', 'q' => $q], ['class' => 'ro-az-link px-2' . ($letra === '' ? ' active' : '')]) ?>
    <?php foreach (range('A', 'Z') as $l): ?>
        <?= Html::a($l, ['/ubicaciones/index', 'letra' => $l, 'q' => $q], ['class' => 'ro-az-link' . ($letra === $l ? ' active' : '')]) ?>
    <?php endforeach; ?>
</nav>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
    <?php foreach ($dataProvider->getModels() as $negocio): ?>
        <div class="col">
            <article class="ro-card">
                <div class="ro-card-img-wrap">
                    <div class="ro-card-placeholder"><?= Html::encode(mb_strtoupper(mb_substr($negocio->nombre, 0, 1))) ?></div>
                </div>
                <div class="ro-card-body">
                    <span class="badge text-bg-primary align-self-start mb-2"><?= Html::encode($negocio->sector->nombre ?? 'General') ?></span>
                    <h2 class="h5 fw-bold mb-1"><?= Html::encode($negocio->nombre) ?></h2>
                    <p class="small text-body-secondary mb-2"><?= Html::encode($negocio->ciudad) ?> · <?= Html::encode($negocio->direccion) ?></p>
                    <p class="small flex-grow-1 mb-0"><?= Html::encode(mb_strimwidth((string)$negocio->descripcion, 0, 110, '...')) ?></p>
                </div>
                <div class="ro-card-footer">
                    <span class="small text-body-secondary"><?= count($negocio->serviciosActivos) ?> servicios</span>
                    <div class="d-flex gap-1">
                        <?= Html::a('Ver ficha', ['/ubicaciones/ver', 'id' => $negocio->id_negocio], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        <?= Html::a('Servicios', ['/ubicaciones/servicios', 'id' => $negocio->id_negocio], ['class' => 'btn btn-primary btn-sm']) ?>
                    </div>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($dataProvider->getTotalCount() === 0): ?>
    <div class="alert alert-info mt-3">No hay ubicaciones que coincidan con el filtro aplicado.</div>
<?php endif; ?>

<?= $this->render('/shared/_paginador_barra', ['dataProvider' => $dataProvider, 'perPage' => $perPage]) ?>
