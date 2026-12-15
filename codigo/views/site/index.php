<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Portal de Reservas OnLine';
?>
<section class="ro-hero">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <h1>Reserva servicios, espacios y eventos en un clic</h1>
            <p class="mb-3">Explora empresas por sector, consulta disponibilidad en tiempo real e inscríbete a talleres y eventos con control de aforo.</p>
            <?= Html::beginForm(['/buscar/index'], 'get', ['class' => 'row g-2']) ?>
                <div class="col-sm-8">
                    <?= Html::textInput('q', '', ['class' => 'form-control form-control-lg', 'placeholder' => '¿Qué buscas? Ej. Restaurante, peluquería, taller...']) ?>
                </div>
                <div class="col-sm-4 d-grid">
                    <?= Html::submitButton('Buscar ahora', ['class' => 'btn btn-light btn-lg fw-semibold text-primary']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
        <div class="col-lg-5 text-lg-end">
            <div class="d-inline-flex flex-wrap gap-2 justify-content-lg-end">
                <?= Html::a('Buscador Avanzado', ['/buscar/index'], ['class' => 'btn btn-outline-light']) ?>
                <?= Html::a('Directorio A-Z', ['/ubicaciones/index'], ['class' => 'btn btn-outline-light']) ?>
                <?= Html::a('Próximos Eventos', ['/eventos/index'], ['class' => 'btn btn-warning fw-semibold']) ?>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($sectores)): ?>
<section class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Explorar por sector</h2>
        <?= Html::a('Ver todos en el buscador &rarr;', ['/buscar/index'], ['class' => 'small text-decoration-none']) ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($sectores as $sec): ?>
            <?= Html::a(Html::encode($sec->nombre), ['/buscar/index', 'id_sector' => $sec->id_sector], ['class' => 'btn btn-outline-primary btn-sm rounded-pill px-3']) ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Ubicaciones destacadas</h2>
        <?= Html::a('Ver directorio completo &rarr;', ['/ubicaciones/index'], ['class' => 'small text-decoration-none']) ?>
    </div>
    <div class="row row-cols-1 row-cols-md-3 g-4">
        <?php foreach ($ubicaciones as $n): ?>
            <div class="col">
                <article class="ro-card">
                    <div class="ro-card-img-wrap">
                        <div class="ro-card-placeholder"><?= Html::encode(mb_strtoupper(mb_substr($n->nombre, 0, 1))) ?></div>
                    </div>
                    <div class="ro-card-body">
                        <span class="badge text-bg-primary align-self-start mb-2"><?= Html::encode($n->sector->nombre ?? 'General') ?></span>
                        <h3 class="h5 fw-bold mb-1"><?= Html::encode($n->nombre) ?></h3>
                        <p class="small text-body-secondary mb-2"><?= Html::encode($n->ciudad) ?> · <?= Html::encode($n->direccion) ?></p>
                        <p class="small mb-0"><?= Html::encode(mb_strimwidth((string)$n->descripcion, 0, 95, '...')) ?></p>
                    </div>
                    <div class="ro-card-footer">
                        <?= Html::a('Ficha', ['/ubicaciones/ver', 'id' => $n->id_negocio], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        <?= Html::a('Servicios', ['/ubicaciones/servicios', 'id' => $n->id_negocio], ['class' => 'btn btn-primary btn-sm']) ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Próximos eventos</h2>
        <?= Html::a('Ver todos los eventos &rarr;', ['/eventos/index'], ['class' => 'small text-decoration-none']) ?>
    </div>
    <div class="row row-cols-1 row-cols-md-3 g-4">
        <?php foreach ($eventos as $ev): ?>
            <?php [$txtEstado, $clsEstado] = $ev->getEstadoDisponibilidad(); ?>
            <div class="col">
                <article class="ro-card">
                    <div class="ro-card-body">
                        <span class="ro-status <?= $clsEstado ?> align-self-start mb-2"><?= Html::encode($txtEstado) ?></span>
                        <h3 class="h5 fw-bold mb-1"><?= Html::encode($ev->titulo) ?></h3>
                        <p class="small text-body-secondary mb-2"><?= date('d/m/Y H:i', strtotime($ev->fecha_inicio)) ?> · <?= Html::encode($ev->negocio->nombre ?? '') ?></p>
                        <p class="small mb-0">Plazas: <strong><?= $ev->getPlazasOcupadas() ?> / <?= (int)$ev->aforo_total ?></strong></p>
                    </div>
                    <div class="ro-card-footer">
                        <strong><?= (float)$ev->precio_entrada > 0 ? number_format((float)$ev->precio_entrada, 2, ',', '.') . ' €' : 'Gratuito' ?></strong>
                        <?= Html::a('Ver e inscribirse', ['/eventos/ver', 'id' => $ev->id_evento], ['class' => 'btn btn-primary btn-sm']) ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>
