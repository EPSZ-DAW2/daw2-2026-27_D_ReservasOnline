<?php
use app\models\Pago;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Evento $model */
/** @var int $plazasDisponibles */

$this->title = $model->titulo;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$esGuest = Yii::$app->user->isGuest;
$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esGestorPropio = $usuario && $model->negocio && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
?>
<div class="evento-view">
    <div class="bubble-glass p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <span class="bubble-badge mb-2"><?= Html::encode($model->negocio->nombre ?? Yii::t('app', 'Evento')) ?></span>
                <h1 class="h3 mb-1"><?= Html::encode($model->titulo) ?></h1>
                <p class="text-body-secondary mb-0">
                    <?= Html::encode($model->fecha_inicio) ?> — <?= Html::encode($model->fecha_fin) ?>
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($esAdmin || $esGestorPropio): ?>
                    <?= Html::a(Yii::t('app', 'Validar QR'), ['validar-qr'], ['class' => 'btn btn-outline-primary']) ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_evento' => $model->id_evento], ['class' => 'btn btn-primary']) ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_evento' => $model->id_evento], [
                        'class' => 'btn btn-danger',
                        'data' => ['confirm' => Yii::t('app', '¿Eliminar este evento?'), 'method' => 'post'],
                    ]) ?>
                <?php elseif (!$esGuest): ?>
                    <?= Html::a(Yii::t('app', 'Denunciar'), ['denunciar', 'id_evento' => $model->id_evento], [
                        'class' => 'btn btn-outline-warning',
                        'data' => ['confirm' => Yii::t('app', '¿Denunciar este evento?'), 'method' => 'post'],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header fw-semibold"><?= Yii::t('app', 'Descripción del evento') ?></div>
                <div class="card-body">
                    <p class="mb-0"><?= nl2br(Html::encode($model->descripcion ?? '')) ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header fw-semibold"><?= Yii::t('app', 'Inscripción') ?></div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong><?= Yii::t('app', 'Precio:') ?></strong>
                        <?= (float) $model->precio_entrada > 0 ? number_format((float) $model->precio_entrada, 2) . ' €' : Yii::t('app', 'Gratis') ?>
                    </p>
                    <p class="mb-3">
                        <strong><?= Yii::t('app', 'Plazas disponibles:') ?></strong>
                        <span class="badge bg-info"><?= (int) $plazasDisponibles ?></span>
                    </p>

                    <div class="bubble-divider"></div>

                    <?php if ($esGuest): ?>
                        <div class="alert alert-light border mb-0">
                            <?= Yii::t('app', 'Debes iniciar sesión para inscribirte en este evento.') ?>
                            <div class="mt-2">
                                <?= Html::a(Yii::t('app', 'Iniciar sesión'), ['/site/login'], ['class' => 'btn btn-primary btn-sm w-100']) ?>
                            </div>
                        </div>
                    <?php elseif ($plazasDisponibles <= 0): ?>
                        <div class="alert alert-warning mb-0"><?= Yii::t('app', 'No quedan plazas disponibles.') ?></div>
                    <?php else: ?>
                        <?= Html::beginForm(['inscribirse', 'id_evento' => $model->id_evento], 'post') ?>
                            <div class="mb-3">
                                <label class="form-label" for="num_entradas"><?= Yii::t('app', 'Número de entradas') ?></label>
                                <?= Html::input('number', 'num_entradas', 1, [
                                    'id' => 'num_entradas',
                                    'class' => 'form-control',
                                    'min' => 1,
                                    'max' => (int) $plazasDisponibles,
                                ]) ?>
                            </div>
                            <?php if ((float) $model->precio_entrada > 0): ?>
                                <div class="mb-3">
                                    <label class="form-label" for="metodo_pago"><?= Yii::t('app', 'Método de pago') ?></label>
                                    <?= Html::dropDownList('metodo_pago', Pago::METODO_PAGO_TARJETA, Pago::optsMetodoPago(), [
                                        'id' => 'metodo_pago',
                                        'class' => 'form-select',
                                    ]) ?>
                                </div>
                            <?php endif; ?>
                            <?= Html::submitButton(Yii::t('app', 'Inscribirme'), ['class' => 'btn btn-primary w-100']) ?>
                        <?= Html::endForm() ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>