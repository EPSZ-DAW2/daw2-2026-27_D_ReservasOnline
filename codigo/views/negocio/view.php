<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */
/** @var bool $siguiendo */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esPropietario = $usuario !== null && (int) $model->id_usuario_gestor === (int) $usuario->id_usuario;
$puedeGestionar = $esAdmin || $esPropietario;

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Establecimientos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="negocio-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($model->nombre) ?></h1>
                <?php if ($model->sector !== null): ?>
                    <small class="text-secondary"><?= Html::encode($model->sector->nombre) ?></small>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(Yii::t('app', 'Explorar'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?php if (!Yii::$app->user->isGuest): ?>
                    <?= Html::a(
                        $siguiendo ? Yii::t('app', 'Siguiendo') : Yii::t('app', 'Seguir'),
                        ['seguir', 'id_negocio' => $model->id_negocio],
                        [
                            'class' => $siguiendo ? 'btn btn-primary btn-sm' : 'btn btn-outline-primary btn-sm',
                            'data' => ['method' => 'post'],
                        ]
                    ) ?>
                    <?php if (!$esPropietario): ?>
                        <?= Html::a(Yii::t('app', 'Denunciar'), ['denunciar', 'id_negocio' => $model->id_negocio], [
                            'class' => 'btn btn-outline-danger btn-sm',
                            'data' => [
                                'method' => 'post',
                                'confirm' => Yii::t('app', '¿Deseas denunciar este establecimiento para su revisión?'),
                            ],
                        ]) ?>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($puedeGestionar): ?>
                    <?= Html::a(Yii::t('app', 'Nuevo servicio'), ['/servicio/create', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Nuevo evento'), ['/evento/create', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-warning btn-sm']) ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_negocio' => $model->id_negocio], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar este establecimiento?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <?php if ($model->isActivo()): ?>
                    <span class="bubble-badge"><?= Yii::t('app', 'Disponible') ?></span>
                <?php else: ?>
                    <span class="badge bg-danger"><?= Yii::t('app', 'No disponible') ?></span>
                <?php endif; ?>
                <?php if (!Yii::$app->user->isGuest): ?>
                    <?= Html::a(
                        Yii::t('app', 'Reservar'),
                        ['/reserva/create', 'id_negocio' => $model->id_negocio],
                        ['class' => 'btn btn-primary btn-sm']
                    ) ?>
                <?php endif; ?>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Sector'),
                        'value' => $model->sector->nombre ?? null,
                        'visible' => $model->sector !== null,
                    ],
                    [
                        'attribute' => 'descripcion',
                        'format' => 'ntext',
                    ],
                    'direccion',
                    'telefono',
                    'email:email',
                    'web_url:url',
                    [
                        'attribute' => 'margen_cancelacion',
                        'value' => Yii::t('app', '{h} horas de antelación', ['h' => (int) $model->margen_cancelacion]),
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>