<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\models\Reserva;

/** @var yii\web\View $this */
/** @var app\models\Reserva $model */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esGestor = $usuario !== null
    && $model->negocio !== null
    && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
$esCliente = $usuario !== null && (int) $model->id_usuario === (int) $usuario->id_usuario;

$estados = Reserva::optsEstado();
$puedeCancelar = in_array((int) $model->estado, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true);

$this->title = Yii::t('app', 'Reserva {loc}', ['loc' => $model->codigo_localizador]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reservas'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="reserva-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($this->title) ?></h1>
                <?php if ($model->negocio !== null): ?>
                    <small class="text-secondary"><?= Html::encode($model->negocio->nombre) ?></small>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(Yii::t('app', 'Volver'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?= Html::a(Yii::t('app', 'Justificante'), ['justificante', 'id_reserva' => $model->id_reserva], [
                    'class' => 'btn btn-outline-primary btn-sm',
                    'target' => '_blank',
                    'rel' => 'noopener',
                ]) ?>
                <?php if ($model->isEstadoPendiente() && ($esCliente || $esAdmin)): ?>
                    <?= Html::a(Yii::t('app', 'Pagar ahora'), ['/pago/create', 'id_reserva' => $model->id_reserva], [
                        'class' => 'btn btn-primary btn-sm',
                    ]) ?>
                <?php endif; ?>
                <?php if ($esAdmin || $esGestor): ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_reserva' => $model->id_reserva], ['class' => 'btn btn-warning btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Marcar completada'), ['cambiar-estado', 'id_reserva' => $model->id_reserva, 'estado' => Reserva::ESTADO_COMPLETADA], [
                        'class' => 'btn btn-outline-primary btn-sm',
                        'data' => ['method' => 'post'],
                    ]) ?>
                <?php endif; ?>
                <?php if ($esAdmin): ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_reserva' => $model->id_reserva], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar esta reserva?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <span class="bubble-badge"><?= Html::encode($estados[(int) $model->estado] ?? (string) $model->estado) ?></span>
                <span class="badge bg-info"><?= Yii::t('app', '{n} plazas', ['n' => (int) $model->num_plazas]) ?></span>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-4'],
                'attributes' => [
                    'codigo_localizador',
                    [
                        'label' => Yii::t('app', 'Establecimiento'),
                        'value' => $model->negocio->nombre ?? Yii::t('app', 'No indicado'),
                    ],
                    [
                        'label' => Yii::t('app', 'Servicio'),
                        'value' => $model->servicio->nombre ?? Yii::t('app', 'No indicado'),
                    ],
                    [
                        'label' => Yii::t('app', 'Recurso'),
                        'value' => $model->recurso->nombre ?? Yii::t('app', 'Asignación general'),
                    ],
                    [
                        'label' => Yii::t('app', 'Titular'),
                        'value' => $model->usuario->nombre_completo ?? $model->usuario->username ?? null,
                        'visible' => $esAdmin || $esGestor,
                    ],
                    [
                        'attribute' => 'fecha_hora_inicio',
                        'format' => ['datetime', 'short'],
                    ],
                    [
                        'attribute' => 'fecha_hora_fin',
                        'format' => ['datetime', 'short'],
                    ],
                    [
                        'attribute' => 'fecha_cancelacion',
                        'format' => ['datetime', 'short'],
                        'visible' => $model->fecha_cancelacion !== null,
                    ],
                    [
                        'attribute' => 'motivo_cancelacion',
                        'visible' => !empty($model->motivo_cancelacion),
                    ],
                ],
            ]) ?>

            <?php if ($puedeCancelar): ?>
                <div class="bubble-glass p-3">
                    <h2 class="h6 mb-2"><?= Yii::t('app', 'Cancelar reserva') ?></h2>
                    <?= Html::beginForm(['cancelar', 'id_reserva' => $model->id_reserva], 'post', ['class' => 'row g-2 align-items-end']) ?>
                        <div class="col-md-8">
                            <label for="motivo-cancelacion" class="form-label"><?= Yii::t('app', 'Motivo (opcional)') ?></label>
                            <input type="text" id="motivo-cancelacion" name="motivo_cancelacion" maxlength="255" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-outline-danger w-100"><?= Yii::t('app', 'Confirmar cancelación') ?></button>
                        </div>
                    <?= Html::endForm() ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>