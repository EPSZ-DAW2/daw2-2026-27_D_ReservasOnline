<?php

/** @var yii\web\View $this */
/** @var app\models\Negocio[] $negociosDestacados */
/** @var app\models\Evento[] $proximosEventos */
/** @var app\models\Sector[] $sectores */

use yii\helpers\Html;

$sectores = $sectores ?? [];
$negociosDestacados = $negociosDestacados ?? [];
$proximosEventos = $proximosEventos ?? [];

$this->title = 'Reservas OnLine — Encuentra y reserva al instante';
?>
<div class="site-index">

    <!-- Hero con buscador -->
    <div class="p-5 mb-5 bg-primary bg-gradient text-white rounded-4 shadow-sm">
        <div class="container-fluid py-2">
            <h1 class="display-5 fw-bold">Reserva en segundos</h1>
            <p class="col-md-8 fs-5 opacity-75">
                Restaurantes, salones de belleza, clases, talleres y eventos con disponibilidad en tiempo real.
            </p>

            <?= Html::beginForm(['/negocio/index'], 'get', ['class' => 'row g-2 mt-4']) ?>
                <div class="col-md-5">
                    <?= Html::textInput('NegocioSearch[nombre]', '', [
                        'class' => 'form-control form-control-lg',
                        'placeholder' => '¿Qué negocio o servicio buscas?',
                    ]) ?>
                </div>
                <div class="col-md-4">
                    <?= Html::textInput('NegocioSearch[ciudad]', '', [
                        'class' => 'form-control form-control-lg',
                        'placeholder' => 'Ciudad (ej. Zamora, Madrid...)',
                    ]) ?>
                </div>
                <div class="col-md-3 d-grid">
                    <?= Html::submitButton('Buscar', ['class' => 'btn btn-dark btn-lg fw-semibold']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- Accesos por sector -->
    <?php if (!empty($sectores)): ?>
        <section class="mb-5">
            <h2 class="h4 fw-bold mb-3">Explora por sector</h2>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($sectores as $sector): ?>
                    <?= Html::a(
                        Html::encode($sector->nombre),
                        ['/negocio/index', 'NegocioSearch[id_sector]' => $sector->id_sector],
                        ['class' => 'btn btn-outline-primary rounded-pill px-3']
                    ) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Negocios destacados -->
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 fw-bold mb-0">Negocios destacados</h2>
            <?= Html::a('Ver todos &rarr;', ['/negocio/index'], ['class' => 'text-decoration-none']) ?>
        </div>

        <?php if (empty($negociosDestacados)): ?>
            <div class="alert alert-light border text-body-secondary">
                Aún no hay negocios activos para mostrar.
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($negociosDestacados as $negocio): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body d-flex flex-column">
                                <span class="badge bg-secondary align-self-start mb-2">
                                    <?= Html::encode($negocio->sector->nombre ?? 'General') ?>
                                </span>
                                <h3 class="h5 card-title fw-bold">
                                    <?= Html::encode($negocio->nombre) ?>
                                </h3>
                                <p class="text-body-secondary small mb-2">
                                    <?= Html::encode($negocio->ciudad) ?> &middot; <?= Html::encode($negocio->direccion) ?>
                                </p>
                                <p class="card-text small flex-grow-1">
                                    <?= Html::encode(mb_strimwidth((string)$negocio->descripcion, 0, 110, '...')) ?>
                                </p>
                                <?= Html::a(
                                    'Ver ficha y reservar',
                                    ['/negocio/view', 'id_negocio' => $negocio->id_negocio],
                                    ['class' => 'btn btn-primary btn-sm mt-2']
                                ) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Próximos eventos -->
    <?php if (!empty($proximosEventos)): ?>
        <section class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h4 fw-bold mb-0">Próximos eventos</h2>
                <?= Html::a('Ver todos &rarr;', ['/evento/index'], ['class' => 'text-decoration-none']) ?>
            </div>

            <div class="row g-4">
                <?php foreach ($proximosEventos as $evento): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-info text-dark">
                                        <?= Yii::$app->formatter->asDate($evento->fecha_inicio, 'short') ?>
                                    </span>
                                    <span class="fw-bold text-success">
                                        <?= $evento->precio_entrada > 0
                                            ? Yii::$app->formatter->asCurrency($evento->precio_entrada, 'EUR')
                                            : 'Gratis' ?>
                                    </span>
                                </div>
                                <h3 class="h5 card-title fw-bold"><?= Html::encode($evento->titulo) ?></h3>
                                <p class="text-body-secondary small mb-2">
                                    <?= Html::encode($evento->negocio->nombre ?? '') ?> &middot; Aforo: <?= (int)$evento->aforo_total ?>
                                </p>
                                <?= Html::a(
                                    'Detalles del evento',
                                    ['/evento/view', 'id_evento' => $evento->id_evento],
                                    ['class' => 'btn btn-outline-primary btn-sm mt-auto']
                                ) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

</div>