<?php
use yii\helpers\Html;
use app\models\HorarioSemanal;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */
/** @var bool $siguiendo */
/** @var app\models\Servicio[] $servicios */
/** @var app\models\HorarioSemanal[] $horarios */
/** @var app\models\Evento[] $eventos */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Negocios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$esGuest = Yii::$app->user->isGuest;
$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esPropietario = $usuario && (int) $model->id_usuario_gestor === (int) $usuario->id_usuario;
?>
<div class="negocio-view">
    <div class="bubble-glass p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="d-flex gap-2 mb-2">
                    <?php if (!empty($model->ciudad)): ?>
                        <span class="bubble-badge"><?= Html::encode($model->ciudad) ?></span>
                    <?php endif; ?>
                    <span class="badge <?= $model->isActivo() ? 'bg-success' : 'bg-secondary' ?>">
                        <?= $model->isActivo() ? Yii::t('app', 'Activo') : Yii::t('app', 'Inactivo') ?>
                    </span>
                </div>
                <h1 class="h3 mb-1"><?= Html::encode($model->nombre) ?></h1>
                <p class="text-body-secondary mb-0"><?= Html::encode($model->direccion ?? '') ?></p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if (!$esGuest): ?>
                    <?= Html::a(
                        $siguiendo ? Yii::t('app', 'Dejar de seguir') : Yii::t('app', 'Seguir'),
                        ['seguir', 'id_negocio' => $model->id_negocio],
                        ['class' => $siguiendo ? 'btn btn-outline-secondary' : 'btn btn-primary', 'data' => ['method' => 'post']]
                    ) ?>
                <?php endif; ?>
                <?php if ($esAdmin || $esPropietario): ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-outline-primary']) ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_negocio' => $model->id_negocio], [
                        'class' => 'btn btn-danger',
                        'data' => ['confirm' => Yii::t('app', '¿Eliminar este negocio?'), 'method' => 'post'],
                    ]) ?>
                <?php elseif (!$esGuest): ?>
                    <?= Html::a(Yii::t('app', 'Denunciar'), ['denunciar', 'id_negocio' => $model->id_negocio], [
                        'class' => 'btn btn-outline-warning',
                        'data' => ['confirm' => Yii::t('app', '¿Denunciar este establecimiento?'), 'method' => 'post'],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header fw-semibold"><?= Yii::t('app', 'Información') ?></div>
                <div class="card-body">
                    <?php if (!empty($model->descripcion)): ?>
                        <p><?= nl2br(Html::encode($model->descripcion)) ?></p>
                    <?php else: ?>
                        <p class="text-body-secondary mb-3"><?= Yii::t('app', 'Este establecimiento todavía no ha añadido una descripción.') ?></p>
                    <?php endif; ?>
                    <?php if ($model->sector !== null): ?>
                        <p class="mb-1"><strong><?= Yii::t('app', 'Sector') ?>:</strong> <?= Html::encode($model->sector->nombre) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($model->codigo_postal)): ?>
                        <p class="mb-0"><strong><?= Yii::t('app', 'Código postal') ?>:</strong> <?= Html::encode($model->codigo_postal) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><?= Yii::t('app', 'Contacto') ?></div>
                <div class="card-body">
                    <p class="mb-2"><strong><?= Yii::t('app', 'Dirección') ?>:</strong><br><?= Html::encode($model->direccion) ?></p>
                    <?php if (!empty($model->telefono)): ?>
                        <p class="mb-2"><strong><?= Yii::t('app', 'Teléfono') ?>:</strong><br>
                            <?= Html::a(Html::encode($model->telefono), 'tel:' . preg_replace('/[^0-9+]/', '', $model->telefono)) ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($model->email_contacto)): ?>
                        <p class="mb-0"><strong><?= Yii::t('app', 'Email') ?>:</strong><br>
                            <?= Html::mailto(Html::encode($model->email_contacto), $model->email_contacto) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header fw-semibold"><?= Yii::t('app', 'Servicios') ?></div>
                <div class="card-body">
                    <?php if ($servicios): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($servicios as $servicio): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between gap-3">
                                        <div>
                                            <h2 class="h6 mb-1"><?= Html::encode($servicio->nombre) ?></h2>
                                            <?php if (!empty($servicio->descripcion)): ?>
                                                <p class="text-body-secondary small mb-1"><?= Html::encode($servicio->descripcion) ?></p>
                                            <?php endif; ?>
                                            <span class="small"><?= (int) $servicio->duracion_minutos ?> <?= Yii::t('app', 'min') ?></span>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            <strong><?= Yii::$app->formatter->asCurrency((float) $servicio->precio, 'EUR') ?></strong>
                                            <?php if (!$esGuest): ?>
                                                <?= Html::a(
                                                    Yii::t('app', 'Reservar'),
                                                    ['/reserva/create', 'id_negocio' => $model->id_negocio, 'id_servicio' => $servicio->id_servicio],
                                                    ['class' => 'btn btn-primary btn-sm d-block mt-2']
                                                ) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Este establecimiento no tiene servicios publicados.') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header fw-semibold"><?= Yii::t('app', 'Horario') ?></div>
                <div class="card-body">
                    <?php if ($horarios): ?>
                        <?php foreach ($horarios as $horario): ?>
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span><?= Html::encode(HorarioSemanal::optsDiaSemana()[$horario->dia_semana] ?? $horario->dia_semana) ?></span>
                                <span><?= Yii::$app->formatter->asTime($horario->hora_apertura, 'short') ?> - <?= Yii::$app->formatter->asTime($horario->hora_cierre, 'short') ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-body-secondary mb-0"><?= Yii::t('app', 'No hay horarios publicados.') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold"><?= Yii::t('app', 'Próximos eventos') ?></div>
        <div class="card-body">
            <?php if ($eventos): ?>
                <div class="row g-3">
                    <?php foreach ($eventos as $evento): ?>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h2 class="h6 mb-1"><?= Html::encode($evento->titulo) ?></h2>
                                <?php if (!empty($evento->descripcion)): ?>
                                    <p class="text-body-secondary small mb-2"><?= Html::encode($evento->descripcion) ?></p>
                                <?php endif; ?>
                                <p class="small mb-2"><?= Yii::$app->formatter->asDatetime($evento->fecha_inicio, 'medium') ?></p>
                                <?= Html::a(Yii::t('app', 'Ver evento'), ['/evento/view', 'id_evento' => $evento->id_evento], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Este establecimiento no tiene eventos próximos.') ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
