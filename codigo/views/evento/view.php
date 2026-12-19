<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\models\Pago;

/** @var yii\web\View $this */
/** @var app\models\Evento $model */
/** @var int $plazasDisponibles */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esGestorPropio = $usuario !== null
    && $model->negocio !== null
    && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
$puedeGestionar = $esAdmin || $esGestorPropio;

$precio = (float) $model->precio_entrada;

$this->title = $model->titulo;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="evento-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($model->titulo) ?></h1>
                <?php if ($model->negocio !== null): ?>
                    <small class="text-secondary"><?= Html::encode($model->negocio->nombre) ?></small>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(Yii::t('app', 'Eventos'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?php if ($puedeGestionar): ?>
                    <?= Html::a(Yii::t('app', 'Validar QR'), ['validar-qr'], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_evento' => $model->id_evento], ['class' => 'btn btn-warning btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_evento' => $model->id_evento], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar este evento?'),
                        ],
                    ]) ?>
                <?php elseif (!Yii::$app->user->isGuest): ?>
                    <?= Html::a(Yii::t('app', 'Denunciar evento'), ['denunciar', 'id_evento' => $model->id_evento], [
                        'class' => 'btn btn-outline-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Deseas denunciar este evento para su revisión?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <span class="bubble-badge">
                    <?= $precio > 0
                        ? Yii::t('app', 'Entrada: {p} €', ['p' => Yii::$app->formatter->asDecimal($precio, 2)])
                        : Yii::t('app', 'Entrada gratuita') ?>
                </span>
                <span class="badge bg-info">
                    <?= Yii::t('app', '{n} plazas disponibles', ['n' => (int) $plazasDisponibles]) ?>
                </span>
                <?php if (!$model->isActivo()): ?>
                    <span class="badge bg-danger"><?= Yii::t('app', 'No disponible') ?></span>
                <?php endif; ?>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-4'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Establecimiento'),
                        'value' => $model->negocio->nombre ?? Yii::t('app', 'No indicado'),
                    ],
                    [
                        'attribute' => 'descripcion',
                        'format' => 'ntext',
                    ],
                    [
                        'attribute' => 'fecha_inicio',
                        'format' => ['datetime', 'short'],
                    ],
                    [
                        'attribute' => 'fecha_fin',
                        'format' => ['datetime', 'short'],
                    ],
                ],
            ]) ?>

            <?php if ($model->isActivo() && (int) $plazasDisponibles > 0): ?>
                <?php if (Yii::$app->user->isGuest): ?>
                    <div class="alert alert-light border mb-0">
                        <?= Yii::t('app', 'Inicia sesión para inscribirte en este evento.') ?>
                        <?= Html::a(Yii::t('app', 'Iniciar sesión'), ['/site/login'], ['class' => 'btn btn-primary btn-sm ms-2']) ?>
                    </div>
                <?php else: ?>
                    <div class="bubble-glass p-3">
                        <h2 class="h6 mb-3"><?= Yii::t('app', 'Inscribirse en el evento') ?></h2>
                        <?= Html::beginForm(['inscribirse', 'id_evento' => $model->id_evento], 'post', ['class' => 'row g-3 align-items-end']) ?>
                            <div class="col-sm-4 col-md-3">
                                <label for="num-entradas" class="form-label"><?= Yii::t('app', 'Número de entradas') ?></label>
                                <input type="number" id="num-entradas" name="num_entradas" value="1" min="1" max="<?= (int) $plazasDisponibles ?>" class="form-control">
                            </div>
                            <?php if ($precio > 0): ?>
                                <div class="col-sm-5 col-md-4">
                                    <label for="metodo-pago" class="form-label"><?= Yii::t('app', 'Método de pago') ?></label>
                                    <?= Html::dropDownList('metodo_pago', Pago::METODO_PAGO_TARJETA, Pago::optsMetodoPago(), [
                                        'id' => 'metodo-pago',
                                        'class' => 'form-select',
                                    ]) ?>
                                </div>
                            <?php endif; ?>
                            <div class="col-sm-3 col-md-3">
                                <button type="submit" class="btn btn-primary w-100"><?= Yii::t('app', 'Confirmar inscripción') ?></button>
                            </div>
                        <?= Html::endForm() ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>