<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = $evento->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Eventos', 'url' => $volverUrl];
$this->params['breadcrumbs'][] = $this->title;
[$txtEstado, $clsEstado] = $evento->getEstadoDisponibilidad();
?>
<div class="mb-3"><?= Html::a('&larr; Volver a eventos (mantener filtros)', $volverUrl, ['class' => 'btn btn-outline-secondary btn-sm']) ?></div>

<div class="ro-admin-card">
    <div class="row g-4">
        <div class="col-lg-8">
            <span class="ro-status <?= $clsEstado ?> mb-2"><?= Html::encode($txtEstado) ?></span>
            <h1 class="h2 fw-bold mb-2"><?= Html::encode($evento->titulo) ?></h1>
            <p class="text-body-secondary">
                Organiza: <?= Html::a(Html::encode($evento->negocio->nombre), ['/ubicaciones/ver', 'id' => $evento->id_negocio]) ?>
                (<?= Html::encode($evento->negocio->ciudad) ?>)
            </p>
            <p><?= nl2br(Html::encode((string)$evento->descripcion)) ?></p>

            <?php if (!empty($evento->anuncios)): ?>
                <h2 class="h6 fw-bold text-uppercase mt-4">Anuncios / Patrocinios</h2>
                <div class="row g-2">
                    <?php foreach ($evento->anuncios as $an): ?>
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-body-tertiary">
                                <div class="fw-semibold"><?= Html::encode($an->titulo) ?></div>
                                <?php if (!empty($an->url_destino)): ?>
                                    <a href="<?= Html::encode($an->url_destino) ?>" target="_blank" rel="noopener" class="small">Más información &rarr;</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-4">
            <div class="p-3 bg-body-tertiary rounded-3 border">
                <ul class="list-unstyled small mb-3">
                    <li><strong>Inicio:</strong> <?= date('d/m/Y H:i', strtotime($evento->fecha_inicio)) ?></li>
                    <li><strong>Fin:</strong> <?= date('d/m/Y H:i', strtotime($evento->fecha_fin)) ?></li>
                    <li><strong>Plazas libres:</strong> <?= $evento->getPlazasDisponibles() ?> de <?= (int)$evento->aforo_total ?></li>
                    <li><strong>Precio:</strong> <?= (float)$evento->precio_entrada > 0 ? number_format((float)$evento->precio_entrada, 2, ',', '.') . ' €' : 'Gratuito' ?></li>
                </ul>
                <?php if ($evento->estaAbiertoInscripcion()): ?>
                    <?php if (Yii::$app->user->isGuest): ?>
                        <?= Html::a('Inicia sesión para inscribirte', ['/site/login'], ['class' => 'btn btn-primary w-100']) ?>
                    <?php else: ?>
                        <?= Html::beginForm(['/eventos/inscribirse', 'id' => $evento->id_evento], 'post') ?>
                            <div class="mb-2">
                                <label class="form-label small" for="num_entradas">Número de entradas</label>
                                <?= Html::input('number', 'num_entradas', 1, ['id' => 'num_entradas', 'min' => 1, 'max' => $evento->getPlazasDisponibles(), 'class' => 'form-control']) ?>
                            </div>
                            <?= Html::submitButton('Confirmar inscripción', ['class' => 'btn btn-success w-100']) ?>
                        <?= Html::endForm() ?>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-warning mb-0 small">Inscripciones cerradas para este evento.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
