<?php
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $codigo */
/** @var app\models\AsistenteEvento|null $entrada */

$this->title = Yii::t('app', 'Validar entrada QR');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="evento-validar-qr">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>

    <div class="card mb-4">
        <div class="card-body">
            <?= Html::beginForm(['validar-qr'], 'get', ['class' => 'row g-2 align-items-end']) ?>
                <div class="col-md-9">
                    <label class="form-label" for="codigo"><?= Yii::t('app', 'Código QR de la entrada') ?></label>
                    <?= Html::textInput('codigo', $codigo, [
                        'id' => 'codigo',
                        'class' => 'form-control',
                        'placeholder' => 'QR-EVT...',
                    ]) ?>
                </div>
                <div class="col-md-3">
                    <?= Html::submitButton(Yii::t('app', 'Buscar'), ['class' => 'btn btn-primary w-100']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <?php if ($entrada !== null): ?>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><?= Html::encode($entrada->evento->titulo ?? '') ?></span>
                <?php if ($entrada->isAsistenciaConfirmada()): ?>
                    <span class="badge bg-success"><?= Yii::t('app', 'Ya confirmada') ?></span>
                <?php else: ?>
                    <span class="badge bg-info"><?= Yii::t('app', 'Sin confirmar') ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong><?= Yii::t('app', 'Código:') ?></strong> <code><?= Html::encode($entrada->codigo_entrada_qr) ?></code></p>
                <p class="mb-2"><strong><?= Yii::t('app', 'Plazas:') ?></strong> <?= (int) $entrada->num_entradas ?></p>
                <p class="mb-3"><strong><?= Yii::t('app', 'Asistente:') ?></strong> <?= Html::encode($entrada->usuario->username ?? ('#' . $entrada->id_usuario)) ?></p>

                <?php if (!$entrada->isAsistenciaConfirmada()): ?>
                    <?= Html::beginForm(['validar-qr'], 'post') ?>
                        <?= Html::hiddenInput('codigo_entrada_qr', $entrada->codigo_entrada_qr) ?>
                        <?= Html::submitButton(Yii::t('app', 'Confirmar asistencia'), ['class' => 'btn btn-success']) ?>
                    <?= Html::endForm() ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>