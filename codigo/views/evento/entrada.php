<?php
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\AsistenteEvento $entrada */
/** @var app\models\Evento $evento */
/** @var app\models\Usuario|null $asistente */
/** @var app\models\Pago|null $pago */

$this->title = Yii::t('app', 'Entrada: {titulo}', ['titulo' => $evento->titulo]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="evento-entrada row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><?= Html::encode($evento->titulo) ?></span>
                <?php if ($entrada->isAsistenciaConfirmada()): ?>
                    <span class="badge bg-success"><?= Yii::t('app', 'Validada') ?></span>
                <?php else: ?>
                    <span class="badge bg-info"><?= Yii::t('app', 'Pendiente') ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body text-center">
                <p class="text-body-secondary mb-2"><?= Yii::t('app', 'Código QR de acceso') ?></p>
                <div class="p-3 mb-3 rounded border">
                    <code class="fs-5"><?= Html::encode($entrada->codigo_entrada_qr) ?></code>
                </div>
                <ul class="list-group list-group-flush text-start">
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= Yii::t('app', 'Asistente') ?></span>
                        <strong><?= Html::encode($asistente->username ?? ('#' . $entrada->id_usuario)) ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= Yii::t('app', 'Plazas') ?></span>
                        <strong><?= (int) $entrada->num_entradas ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= Yii::t('app', 'Fecha') ?></span>
                        <strong><?= Html::encode($evento->fecha_inicio) ?></strong>
                    </li>
                    <?php if ($pago !== null): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?= Yii::t('app', 'Importe pagado') ?></span>
                            <strong><?= number_format((float) $pago->importe, 2) ?> €</strong>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>