<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/** @var yii\web\View $this */
/** @var app\models\AsistenteEvento $entrada */
/** @var app\models\Evento $evento */
/** @var app\models\Usuario|null $asistente */
/** @var app\models\Pago|null $pago */

$this->title = 'Entrada ' . $entrada->codigo_entrada_qr;

$this->registerJsFile('@web/js/qrcode.min.js', ['position' => View::POS_END]);
$this->registerJs(
    'new QRCode(document.getElementById("qr-entrada"), { text: '
    . Json::encode((string) $entrada->codigo_entrada_qr)
    . ', width: 180, height: 180 });',
    View::POS_END
);
?>

<div class="mb-3">
    <?= Html::a('Volver al evento', ['view', 'id_evento' => $evento->id_evento], ['class' => 'btn btn-outline-secondary']) ?>
</div>

<div class="card">
    <div class="card-header">
        <h1 class="h4 mb-0"><?= Html::encode($evento->titulo) ?></h1>
        <small class="text-muted"><?= Html::encode($evento->negocio->nombre ?? '') ?></small>
    </div>

    <div class="card-body">
        <?php if (!$evento->isActivo()): ?>
            <div class="alert alert-warning">Este evento figura actualmente como inactivo.</div>
        <?php endif; ?>

        <div class="row g-4 align-items-start">
            <div class="col-md-8">
                <?php if ($asistente !== null): ?>
                    <p><strong>Asistente:</strong> <?= Html::encode(trim($asistente->nombre . ' ' . ($asistente->apellidos ?? ''))) ?></p>
                <?php endif; ?>
                <p><strong>Dirección:</strong> <?= Html::encode(trim(($evento->negocio->direccion ?? '') . ', ' . ($evento->negocio->ciudad ?? ''), ', ')) ?></p>
                <p><strong>Inicio:</strong> <?= Html::encode($evento->fecha_inicio) ?></p>
                <p><strong>Fin:</strong> <?= Html::encode($evento->fecha_fin) ?></p>
                <p><strong>Entradas:</strong> <?= (int) $entrada->num_entradas ?></p>
                <p><strong>Fecha de inscripción:</strong> <?= Html::encode($entrada->fecha_inscripcion) ?></p>
                <?php if ($pago !== null): ?>
                    <p><strong>Pago:</strong> <?= Html::encode(number_format((float) $pago->importe, 2, ',', '.')) ?> <?= Html::encode($pago->moneda) ?> (<?= Html::encode($pago->estado_pago) ?>)</p>
                <?php else: ?>
                    <p><strong>Acceso:</strong> Gratuito</p>
                <?php endif; ?>
            </div>

            <div class="col-md-4 text-center">
                <div class="border rounded p-2 d-inline-block bg-white">
                    <div id="qr-entrada"></div>
                    <div class="font-monospace small mt-1"><?= Html::encode($entrada->codigo_entrada_qr) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>