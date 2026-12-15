<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = $negocio->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Ubicaciones', 'url' => $volverUrl];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="mb-3"><?= Html::a('&larr; Volver al listado (mantener filtros)', $volverUrl, ['class' => 'btn btn-outline-secondary btn-sm']) ?></div>

<div class="ro-admin-card">
    <div class="row g-4">
        <div class="col-lg-8">
            <span class="badge text-bg-primary mb-2"><?= Html::encode($negocio->sector->nombre ?? 'General') ?></span>
            <h1 class="h2 fw-bold mb-2"><?= Html::encode($negocio->nombre) ?></h1>
            <p class="text-body-secondary"><?= Html::encode($negocio->direccion) ?>, <?= Html::encode(trim(($negocio->codigo_postal ?? '') . ' ' . $negocio->ciudad)) ?></p>
            <p><?= nl2br(Html::encode((string)$negocio->descripcion)) ?></p>

            <h2 class="h5 fw-bold mt-4">Servicios disponibles (<?= count($negocio->serviciosActivos) ?>)</h2>
            <?php if (empty($negocio->serviciosActivos)): ?>
                <p class="small text-body-secondary">Esta ubicación aún no tiene servicios activos publicados.</p>
            <?php else: ?>
                <div class="list-group mb-3">
                    <?php foreach ($negocio->serviciosActivos as $s): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= Html::encode($s->nombre) ?></strong>
                                <div class="small text-body-secondary"><?= (int)$s->duracion_minutos ?> min</div>
                            </div>
                            <span class="fw-bold text-primary"><?= number_format((float)$s->precio, 2, ',', '.') ?> €</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?= Html::a('Ver todos los servicios y disponibilidad', ['/ubicaciones/servicios', 'id' => $negocio->id_negocio], ['class' => 'btn btn-primary']) ?>

            <?php if (!empty($negocio->eventos)): ?>
                <h2 class="h5 fw-bold mt-4">Eventos organizados</h2>
                <div class="list-group">
                    <?php foreach ($negocio->eventos as $ev): ?>
                        <?php if ((int)$ev->activo !== 1) continue; ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= Html::encode($ev->titulo) ?></strong>
                                <div class="small text-body-secondary"><?= date('d/m/Y H:i', strtotime($ev->fecha_inicio)) ?></div>
                            </div>
                            <?= Html::a('Ver evento', ['/eventos/ver', 'id' => $ev->id_evento], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="p-3 bg-body-tertiary rounded-3 border">
                <h2 class="h6 fw-bold text-uppercase">Contacto y Condiciones</h2>
                <ul class="list-unstyled small mb-3">
                    <li><strong>Teléfono:</strong> <?= Html::encode($negocio->telefono ?: 'No indicado') ?></li>
                    <li><strong>Email:</strong> <?= Html::encode($negocio->email_contacto ?: 'No indicado') ?></li>
                    <li><strong>Cancelación gratuita:</strong> <?= (int)$negocio->margen_cancelacion ?> h antes</li>
                    <li><strong>Aforo total recursos:</strong> <?= $negocio->getAforoTotal() ?> plazas</li>
                </ul>
                <h3 class="h6 fw-bold">Horario semanal</h3>
                <?php if (empty($negocio->horarios)): ?>
                    <p class="small text-body-secondary mb-0">Horario no especificado.</p>
                <?php else: ?>
                    <ul class="list-unstyled small mb-0">
                        <?php foreach ($negocio->horarios as $h): ?>
                            <li><?= Html::encode($h->getNombreDia()) ?>: <?= substr((string)$h->hora_apertura, 0, 5) ?> - <?= substr((string)$h->hora_cierre, 0, 5) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
