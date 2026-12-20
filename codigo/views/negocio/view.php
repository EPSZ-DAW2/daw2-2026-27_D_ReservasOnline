<?php
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */
/** @var bool $siguiendo */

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

    <div class="card">
        <div class="card-header fw-semibold"><?= Yii::t('app', 'Información') ?></div>
        <div class="card-body">
            <p class="mb-0"><?= nl2br(Html::encode($model->descripcion ?? '')) ?></p>
        </div>
    </div>
</div>