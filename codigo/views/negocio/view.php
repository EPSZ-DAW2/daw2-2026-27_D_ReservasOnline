<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */
/** @var bool $siguiendo */
/** @var app\models\Usuario|null $usuario */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esGestorPropio = $usuario !== null
    && (int) $model->id_usuario_gestor === (int) $usuario->id_usuario;

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Establecimientos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="negocio-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($this->title) ?></h1>
                <small class="text-secondary">
                    <?= Html::encode($model->sector->nombre ?? Yii::t('app', 'Establecimiento')) ?>
                    · <?= Html::encode($model->ciudad) ?>
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(Yii::t('app', 'Volver'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>

                <?= Html::a(
                    Yii::t('app', 'Reservar'),
                    ['/reserva/create', 'id_negocio' => $model->id_negocio],
                    ['class' => 'btn btn-primary btn-sm']
                ) ?>

                <?php if (!Yii::$app->user->isGuest): ?>
                    <?= Html::a(
                        $siguiendo ? Yii::t('app', 'Dejar de seguir') : Yii::t('app', 'Seguir'),
                        ['seguir', 'id_negocio' => $model->id_negocio],
                        [
                            'class' => $siguiendo ? 'btn btn-outline-danger btn-sm' : 'btn btn-outline-primary btn-sm',
                            'data' => ['method' => 'post'],
                        ]
                    ) ?>
                <?php endif; ?>

                <?php if ($esAdmin || $esGestorPropio): ?>
                    <?= Html::a(
                        Yii::t('app', 'Editar'),
                        ['update', 'id_negocio' => $model->id_negocio],
                        ['class' => 'btn btn-warning btn-sm']
                    ) ?>
                <?php endif; ?>

                <?php if ($esAdmin): ?>
                    <?= Html::a(
                        Yii::t('app', 'Eliminar'),
                        ['delete', 'id_negocio' => $model->id_negocio],
                        [
                            'class' => 'btn btn-danger btn-sm',
                            'data' => [
                                'method' => 'post',
                                'confirm' => Yii::t('app', '¿Eliminar este establecimiento?'),
                            ],
                        ]
                    ) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap align-items-center gap-2">
                <?php if ($model->sector !== null): ?>
                    <span class="badge bg-info"><?= Html::encode($model->sector->nombre) ?></span>
                <?php endif; ?>

                <?php if (!$model->isActivo()): ?>
                    <span class="badge bg-secondary"><?= Yii::t('app', 'No disponible temporalmente') ?></span>
                <?php endif; ?>
            </div>

            <?php if (!empty($model->descripcion)): ?>
                <p class="mb-4"><?= nl2br(Html::encode($model->descripcion)) ?></p>
            <?php endif; ?>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Sector'),
                        'value' => $model->sector->nombre ?? Yii::t('app', 'No especificado'),
                    ],
                    [
                        'attribute' => 'direccion',
                        'value' => trim($model->direccion . ($model->codigo_postal ? ', ' . $model->codigo_postal : '') . ' ' . $model->ciudad),
                    ],
                    [
                        'attribute' => 'telefono',
                        'visible' => !empty($model->telefono),
                    ],
                    [
                        'attribute' => 'email_contacto',
                        'format' => 'email',
                        'visible' => !empty($model->email_contacto),
                    ],
                    [
                        'attribute' => 'margen_cancelacion',
                        'label' => Yii::t('app', 'Cancelación gratuita'),
                        'value' => Yii::t('app', 'Hasta {h} horas antes', ['h' => (int) $model->margen_cancelacion]),
                    ],
                ],
            ]) ?>

            <?php if ($esAdmin || $esGestorPropio): ?>
                <div class="mt-3 pt-3 border-top">
                    <p class="small text-secondary mb-0">
                        <?= Yii::t('app', 'Información de gestión: slug "{slug}" · estado: {estado} · alta: {fecha}', [
                            'slug' => $model->slug,
                            'estado' => $model->isActivo() ? Yii::t('app', 'Activo') : Yii::t('app', 'Inactivo'),
                            'fecha' => Yii::$app->formatter->asDatetime($model->fecha_creacion, 'short'),
                        ]) ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>