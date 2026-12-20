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
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h4 mb-0"><?= Html::encode($this->title) ?></h1>
            <?= Html::a(Yii::t('app', 'Volver a eventos'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
        </div>

        <div class="card-body">
            <?= Html::beginForm(['validar-qr'], 'post', ['class' => 'row g-3 align-items-end mb-4']) ?>
            <div class="col-md-8">
                <label for="codigo-qr" class="form-label"><?= Yii::t('app', 'Código de entrada QR') ?></label>
                <input
                    type="text"
                    id="codigo-qr"
                    name="codigo"
                    value="<?= Html::encode($codigo) ?>"
                    class="form-control font-monospace"
                    placeholder="<?= Yii::t('app', 'Introduce o escanea el código QR...') ?>"
                    autofocus
                    required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                    <?= Yii::t('app', 'Validar entrada') ?>
                </button>
            </div>
            <?= Html::endForm() ?>

            <?php if ($entrada !== null): ?>
                <div class="border rounded p-3 bg-light">
                    <h2 class="h6 mb-3"><?= Yii::t('app', 'Datos de la entrada encontrada') ?></h2>
                    <dl class="row mb-0">
                        <?php if ($entrada->evento !== null): ?>
                            <dt class="col-sm-4"><?= Yii::t('app', 'Evento') ?></dt>
                            <dd class="col-sm-8"><?= Html::encode($entrada->evento->titulo) ?></dd>
                        <?php endif; ?>

                        <?php if ($entrada->usuario !== null): ?>
                            <dt class="col-sm-4"><?= Yii::t('app', 'Asistente') ?></dt>
                            <dd class="col-sm-8"><?= Html::encode(trim($entrada->usuario->nombre . ' ' . ($entrada->usuario->apellidos ?? ''))) ?></dd>
                        <?php endif; ?>

                        <dt class="col-sm-4"><?= Yii::t('app', 'Código QR') ?></dt>
                        <dd class="col-sm-8 font-monospace"><?= Html::encode($entrada->codigo_entrada_qr) ?></dd>

                        <dt class="col-sm-4"><?= Yii::t('app', 'Número de entradas') ?></dt>
                        <dd class="col-sm-8"><?= (int) $entrada->num_entradas ?></dd>

                        <dt class="col-sm-4"><?= Yii::t('app', 'Fecha de inscripción') ?></dt>
                        <dd class="col-sm-8"><?= Html::encode(Yii::$app->formatter->asDatetime($entrada->fecha_inscripcion, 'short')) ?></dd>
                    </dl>
                </div>
            <?php elseif ($codigo !== ''): ?>
                <div class="alert alert-danger mb-0">
                    <?= Yii::t('app', 'No se encontró ninguna entrada válida para el código indicado.') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>