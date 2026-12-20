<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\models\Pago;

/** @var yii\web\View $this */
/** @var app\models\Pago $model */
/** @var app\models\Usuario|null $usuario */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esGestorNegocio = $usuario !== null
    && $model->reserva !== null
    && $model->reserva->negocio !== null
    && (int) $model->reserva->negocio->id_usuario_gestor === (int) $usuario->id_usuario;

$metodos = Pago::optsMetodoPago();
$estados = Pago::optsEstadoPago();
$tipos = Pago::optsTipoCobro();

$this->title = Yii::t('app', 'Recibo de pago');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Pagos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="pago-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($this->title) ?></h1>
                <small class="text-secondary"><?= Html::encode($model->referencia_pasarela) ?></small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(Yii::t('app', 'Volver'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?php if ($model->reserva !== null): ?>
                    <?= Html::a(
                        Yii::t('app', 'Ver reserva'),
                        ['/reserva/view', 'id_reserva' => $model->id_reserva],
                        ['class' => 'btn btn-outline-primary btn-sm']
                    ) ?>
                <?php endif; ?>
                <?php if (($esAdmin || $esGestorNegocio) && $model->isEstadoPagoPagado()): ?>
                    <?= Html::a(Yii::t('app', 'Reembolso total'), ['reembolsar', 'id_pago' => $model->id_pago, 'parcial' => 0], [
                        'class' => 'btn btn-outline-warning btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Registrar reembolso total de este pago?'),
                        ],
                    ]) ?>
                    <?= Html::a(Yii::t('app', 'Reembolso parcial'), ['reembolsar', 'id_pago' => $model->id_pago, 'parcial' => 1], [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Registrar reembolso parcial de este pago?'),
                        ],
                    ]) ?>
                <?php endif; ?>
                <?php if ($esAdmin): ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_pago' => $model->id_pago], ['class' => 'btn btn-warning btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_pago' => $model->id_pago], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar este registro de pago?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <span class="bubble-badge">
                    <?= Yii::$app->formatter->asDecimal((float) $model->importe, 2) ?> <?= Html::encode($model->moneda ?: 'EUR') ?>
                </span>
                <span class="badge bg-info"><?= Html::encode($estados[$model->estado_pago] ?? $model->estado_pago) ?></span>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Concepto'),
                        'value' => $tipos[$model->tipo_cobro] ?? $model->tipo_cobro,
                    ],
                    [
                        'label' => Yii::t('app', 'Método de pago'),
                        'value' => $metodos[$model->metodo_pago] ?? $model->metodo_pago,
                    ],
                    [
                        'label' => Yii::t('app', 'Estado'),
                        'value' => $estados[$model->estado_pago] ?? $model->estado_pago,
                    ],
                    'referencia_pasarela',
                    [
                        'label' => Yii::t('app', 'Localizador de reserva'),
                        'value' => $model->reserva->codigo_localizador ?? null,
                        'visible' => $model->reserva !== null,
                    ],
                    [
                        'attribute' => 'fecha_hora',
                        'format' => ['datetime', 'short'],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>