<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\models\Usuario;

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

$usuarioActual = Yii::$app->user->identity;
$esAdmin = $usuarioActual !== null && $usuarioActual->esAdministrador();
$esPropio = $usuarioActual !== null && (int) $model->id_usuario === (int) $usuarioActual->id_usuario;

$roles = method_exists(Usuario::class, 'optsRol') ? Usuario::optsRol() : [];
$rolTexto = $roles[$model->rol] ?? (string) $model->rol;

$nombreVisible = $model->nombre_completo ?? $model->username ?? Yii::t('app', 'Perfil de usuario');

$this->title = $esPropio ? Yii::t('app', 'Mi perfil') : $nombreVisible;
if ($esAdmin) {
    $this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Usuarios'), 'url' => ['index']];
}
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($nombreVisible) ?></h1>
                <?php if (!empty($model->username)): ?>
                    <small class="text-secondary">@<?= Html::encode($model->username) ?></small>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($esAdmin): ?>
                    <?= Html::a(Yii::t('app', 'Listado'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?php endif; ?>
                <?= Html::a(Yii::t('app', 'Editar perfil'), ['update', 'id_usuario' => $model->id_usuario], ['class' => 'btn btn-primary btn-sm']) ?>
                <?php if ($esAdmin && !$esPropio): ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_usuario' => $model->id_usuario], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar esta cuenta de usuario?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <span class="bubble-badge"><?= Html::encode($rolTexto) ?></span>
                <?php if (isset($model->activo)): ?>
                    <?php if ((int) $model->activo === 1): ?>
                        <span class="badge bg-info"><?= Yii::t('app', 'Cuenta activa') ?></span>
                    <?php else: ?>
                        <span class="badge bg-secondary"><?= Yii::t('app', 'Cuenta inactiva') ?></span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    'username',
                    'nombre_completo',
                    'email:email',
                    'telefono',
                    [
                        'label' => Yii::t('app', 'Rol'),
                        'value' => $rolTexto,
                    ],
                    [
                        'attribute' => 'fecha_registro',
                        'format' => ['datetime', 'short'],
                        'visible' => $model->hasAttribute('fecha_registro') && !empty($model->fecha_registro),
                    ],
                ],
            ]) ?>

            <?php if ($esAdmin): ?>
                <div class="bubble-divider"></div>
                <p class="small text-secondary mb-0">
                    <?= Yii::t('app', 'Diagnóstico (solo admin): cuenta #{id}', ['id' => (int) $model->id_usuario]) ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>