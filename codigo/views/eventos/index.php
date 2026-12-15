<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Próximos Eventos';
$this->params['breadcrumbs'][] = $this->title;
?>
<section class="ro-hero">
    <h1>Visor Público de Eventos</h1>
    <p>Consulta talleres, clases, conciertos y reuniones con control de aforo en tiempo real.</p>
</section>

<div class="ro-search-panel">
    <?= Html::beginForm(['/eventos/index'], 'get', ['class' => 'row g-2 align-items-end']) ?>
        <div class="col-md-3">
            <label class="form-label">Ubicación</label>
            <?= Html::dropDownList('id_negocio', $filtros['idNegocio'], $ubicaciones, ['prompt' => 'Todas', 'class' => 'form-select']) ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Sector</label>
            <?= Html::dropDownList('id_sector', $filtros['idSector'], $sectores, ['prompt' => 'Todos', 'class' => 'form-select']) ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Desde fecha</label>
            <?= Html::input('date', 'fecha', $filtros['fecha'], ['class' => 'form-control']) ?>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary flex-grow-1']) ?>
            <?= Html::a('Quitar', ['/eventos/index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    <?= Html::endForm() ?>
</div>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
    <?php foreach ($dataProvider->getModels() as $ev): ?>
        <?php [$txtEstado, $clsEstado] = $ev->getEstadoDisponibilidad(); ?>
        <div class="col">
            <article class="ro-card">
                <div class="ro-card-img-wrap">
                    <?php if (!empty($ev->cartel_url)): ?>
                        <img src="<?= Html::encode($ev->cartel_url) ?>" alt="<?= Html::encode($ev->titulo) ?>">
                    <?php else: ?>
                        <div class="ro-card-placeholder">&#127915;</div>
                    <?php endif; ?>
                </div>
                <div class="ro-card-body">
                    <span class="ro-status <?= $clsEstado ?> align-self-start mb-2"><?= Html::encode($txtEstado) ?></span>
                    <h2 class="h5 fw-bold mb-1"><?= Html::encode($ev->titulo) ?></h2>
                    <p class="small text-body-secondary mb-2">
                        <?= date('d/m/Y H:i', strtotime($ev->fecha_inicio)) ?> · <?= Html::encode($ev->negocio->nombre ?? '') ?>
                    </p>
                    <p class="small mb-0">Aforo: <strong><?= $ev->getPlazasOcupadas() ?>/<?= (int)$ev->aforo_total ?></strong></p>
                </div>
                <div class="ro-card-footer">
                    <strong><?= (float)$ev->precio_entrada > 0 ? number_format((float)$ev->precio_entrada, 2, ',', '.') . ' €' : 'Gratuito' ?></strong>
                    <?= Html::a('Ver ficha', ['/eventos/ver', 'id' => $ev->id_evento], ['class' => 'btn btn-primary btn-sm']) ?>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($dataProvider->getTotalCount() === 0): ?>
    <div class="alert alert-info mt-3">No hay eventos próximos disponibles con estos filtros.</div>
<?php endif; ?>

<?= $this->render('/shared/_paginador_barra', ['dataProvider' => $dataProvider, 'perPage' => $filtros['perPage']]) ?>
