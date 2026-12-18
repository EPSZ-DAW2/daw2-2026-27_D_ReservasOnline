<?php

use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var app\models\Reserva $model */
/** @var app\models\Pago[] $pagos */

$this->title = 'Justificante ' . $model->codigo_localizador;

$estados = Reserva::optsEstado();
$estadoTexto = $estados[(int) $model->estado] ?? 'Desconocido';

$this->registerJsFile('@web/js/qrcode.min.js');
$this->registerJs(
    'new QRCode(document.getElementById("qr-reserva"), { text: '
    . Json::encode($model->codigo_localizador)
    . ', width: 160, height: 160 });'
);
?>

<div class="mb-3">
    <?= Html::a('Volver a la reserva', ['view', 'id_reserva' => $model->id_reserva], ['class' => 'btn btn-outline-secondary']) ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h4 mb-0">Justificante de reserva</h1>
            <small class="text-muted"><?= Html::encode($model->negocio->nombre ?? '') ?></small>
        </div>
        <span class="badge bg-secondary"><?= Html::encode($estadoTexto) ?></span>
    </div>

    <div class="card-body">
        <div class="row g-4 align-items-start">
            <div class="col-md-8">
                <p><strong>Localizador:</strong> <?= Html::encode($model->codigo_localizador) ?></p>
                <p><strong>Dirección:</strong> <?= Html::encode(trim(($model->negocio->direccion ?? '') . ', ' . ($model->negocio->ciudad ?? ''), ', ')) ?></p>
                <p><strong>Servicio:</strong> <?= Html::encode($model->servicio->nombre ?? '') ?></p>
                <?php if ($model->recurso !== null): ?>
                    <p><strong>Recurso:</strong> <?= Html::encode($model->recurso->nombre) ?></p>
                <?php endif; ?>
                <p><strong>Inicio:</strong> <?= Html::encode($model->fecha_hora_inicio) ?></p>
                <p><strong>Fin:</strong> <?= Html::encode($model->fecha_hora_fin) ?></p>
                <p><strong>Plazas:</strong> <?= (int) $model->num_plazas ?></p>
                <?php if (!empty($model->notas_cliente)): ?>
                    <p><strong>Notas:</strong> <?= Html::encode($model->notas_cliente) ?></p>
                <?php endif; ?>

                <?php if (!empty($pagos)): ?>
                    <hr>
                    <p class="mb-2"><strong>Pagos registrados:</strong></p>
                    <?php foreach ($pagos as $pago): ?>
                        <p class="mb-1 small">
                            <?= Html::encode(number_format((float) $pago->importe, 2, ',', '.')) ?> <?= Html::encode($pago->moneda) ?>
                            (<?= Html::encode($pago->tipo_cobro) ?> · <?= Html::encode($pago->estado_pago) ?>)
                            <?php if (!empty($pago->referencia_pasarela)): ?>
                                — <code><?= Html::encode($pago->referencia_pasarela) ?></code>
                            <?php endif; ?>
                        </p>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="col-md-4 text-center">
                <div class="border rounded p-3 d-inline-block">
                    <div id="qr-reserva"></div>
                    <div class="font-monospace small mt-2"><?= Html::encode($model->codigo_localizador) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>