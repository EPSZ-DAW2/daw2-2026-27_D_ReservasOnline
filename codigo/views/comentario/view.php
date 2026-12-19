<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Comentario $model */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esGestorPropio = $usuario !== null
    && $model->negocio !== null
    && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
$esAutor = $usuario !== null && (int) $model->id_usuario === (int) $usuario->id_usuario;

$this->title = Yii::t('app', 'Detalle de valoración');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Valoraciones'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="comentario-view">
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
                <?php if ($model->negocio !== null): ?>
                    <?= Html::a(
                        Yii::t('app', 'Ver establecimiento'),
                        ['/negocio/view', 'id_negocio' => $model->id_negocio],
                        ['class' => 'btn btn-outline-primary btn-sm']
                    ) ?>
                <?php endif; ?>
                <?php if (($esGestorPropio || $esAdmin) && $model->id_comentario_padre === null): ?>
                    <?= Html::a(
                        Yii::t('app', 'Responder'),
                        ['responder', 'id_comentario' => $model->id_comentario],
                        ['class' => 'btn btn-primary btn-sm']
                    ) ?>
                <?php endif; ?>
                <?php if (!Yii::$app->user->isGuest && !$esAutor && (int) $model->bloqueado !== 1): ?>
                    <?= Html::a(
                        Yii::t('app', 'Denunciar'),
                        ['denunciar', 'id_comentario' => $model->id_comentario],
                        [
                            'class' => 'btn btn-outline-danger btn-sm',
                            'data' => [
                                'method' => 'post',
                                'confirm' => Yii::t('app', '¿Deseas denunciar este comentario para su revisión?'),
                            ],
                        ]
                    ) ?>
                <?php endif; ?>
                <?php if ($esAdmin): ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_comentario' => $model->id_comentario], ['class' => 'btn btn-warning btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_comentario' => $model->id_comentario], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar este comentario?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap align-items-center gap-2">
                <?php if ($model->puntuacion !== null): ?>
                    <span class="bubble-badge"><?= Yii::t('app', '{n} / 5', ['n' => (int) $model->puntuacion]) ?></span>
                <?php else: ?>
                    <span class="badge bg-info"><?= Yii::t('app', 'Respuesta del establecimiento') ?></span>
                <?php endif; ?>

                <?php if ((int) $model->bloqueado === 1): ?>
                    <span class="badge bg-danger"><?= Yii::t('app', 'Bloqueado en revisión') ?></span>
                <?php endif; ?>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Establecimiento'),
                        'value' => $model->negocio->nombre ?? Yii::t('app', 'No disponible'),
                    ],
                    [
                        'label' => Yii::t('app', 'Autor'),
                        'value' => $model->usuario->nombre_completo ?? $model->usuario->username ?? Yii::t('app', 'Usuario'),
                    ],
                    [
                        'attribute' => 'titulo',
                        'visible' => !empty($model->titulo),
                    ],
                    [
                        'attribute' => 'texto',
                        'format' => 'ntext',
                    ],
                    [
                        'attribute' => 'fecha_creacion',
                        'format' => ['datetime', 'short'],
                    ],
                ],
            ]) ?>

            <?php if ($esAdmin): ?>
                <div class="bubble-divider"></div>
                <p class="small text-secondary mb-0">
                    <?= Yii::t('app', 'Diagnóstico (solo admin): ref #{id} · denuncias: {d} · bloqueado: {b}', [
                        'id' => (int) $model->id_comentario,
                        'd' => (int) $model->num_denuncias,
                        'b' => (int) $model->bloqueado,
                    ]) ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>