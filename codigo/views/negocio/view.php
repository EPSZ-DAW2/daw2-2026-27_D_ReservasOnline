<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Negocios', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="negocio-view">

    <!-- Cabecera -->
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <span class="badge bg-primary mb-2">
                <?= Html::encode($model->sector->nombre ?? 'General') ?>
            </span>
            <h1 class="mb-1"><?= Html::encode($model->nombre) ?></h1>
            <p class="text-body-secondary mb-0">
                <?= Html::encode($model->direccion) ?>, <?= Html::encode($model->ciudad) ?>
                <?= $model->codigo_postal ? '(' . Html::encode($model->codigo_postal) . ')' : '' ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <?= Html::a('Editar', ['update', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-outline-primary']) ?>
            <?= Html::a('Eliminar', ['delete', 'id_negocio' => $model->id_negocio], [
                'class' => 'btn btn-outline-danger',
                'data' => [
                    'confirm' => '¿Seguro que quieres eliminar este negocio?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Columna principal: descripción y servicios -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 fw-bold">Sobre el negocio</h2>
                    <p class="mb-0">
                        <?= nl2br(Html::encode($model->descripcion ?: 'Sin descripción disponible.')) ?>
                    </p>
                </div>
            </div>

            <!-- Servicios disponibles -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent fw-bold">
                    Servicios disponibles (<?= count($model->servicios) ?>)
                </div>
                <div class="list-group list-group-flush">
                    <?php if (empty($model->servicios)): ?>
                        <div class="list-group-item text-body-secondary">
                            Este negocio aún no tiene servicios dados de alta.
                        </div>
                    <?php else: ?>
                        <?php foreach ($model->servicios as $servicio): ?>
                            <?php if (!$servicio->activo) continue; ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
                                <div>
                                    <div class="fw-semibold"><?= Html::encode($servicio->nombre) ?></div>
                                    <div class="small text-body-secondary">
                                        Duración: <?= (int)$servicio->duracion_minutos ?> min
                                        <?php if ($servicio->requiere_fianza): ?>
                                            &middot; Fianza: <?= Yii::$app->formatter->asCurrency($servicio->importe_fianza, 'EUR') ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="fw-bold fs-5">
                                        <?= Yii::$app->formatter->asCurrency($servicio->precio, 'EUR') ?>
                                    </span>
                                    <?= Html::a(
                                        'Reservar',
                                        [
                                            '/reserva/create',
                                            'id_negocio' => $model->id_negocio,
                                            'id_servicio' => $servicio->id_servicio,
                                        ],
                                        ['class' => 'btn btn-primary btn-sm']
                                    ) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Comentarios / Reseñas -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-bold">
                    Opiniones de clientes
                </div>
                <div class="card-body">
                    <?php if (empty($model->comentarios)): ?>
                        <p class="text-body-secondary mb-0">Todavía no hay opiniones para este negocio.</p>
                    <?php else: ?>
                        <?php foreach ($model->comentarios as $comentario): ?>
                            <?php if ($comentario->bloqueado || $comentario->id_comentario_padre !== null) continue; ?>
                            <div class="border-bottom pb-3 mb-3">
                                <div class="d-flex justify-content-between">
                                    <strong><?= Html::encode($comentario->usuario->nombreCompleto ?? 'Usuario') ?></strong>
                                    <?php if ($comentario->puntuacion): ?>
                                        <span class="text-warning fw-bold">
                                            <?= str_repeat('&#9733;', (int)$comentario->puntuacion) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="mb-1 mt-1 small"><?= Html::encode($comentario->texto) ?></p>
                                <span class="text-body-secondary" style="font-size: 0.75rem;">
                                    <?= Yii::$app->formatter->asDatetime($comentario->fecha_creacion, 'short') ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Columna lateral: contacto y política -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold text-uppercase text-body-secondary mb-3">Información de contacto</h2>
                    <ul class="list-unstyled mb-0 small">
                        <li class="mb-2"><strong>Teléfono:</strong> <?= Html::encode($model->telefono ?: 'No indicado') ?></li>
                        <li class="mb-2"><strong>Email:</strong> <?= Html::encode($model->email_contacto ?: 'No indicado') ?></li>
                        <li class="mb-2">
                            <strong>Cancelación gratuita:</strong>
                            hasta <?= (int)$model->margen_cancelacion ?> h antes
                        </li>
                        <li>
                            <strong>Gestor:</strong>
                            <?= Html::encode($model->usuarioGestor->nombreCompleto ?? 'N/D') ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>