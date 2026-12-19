<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\models\Incidencia;

/** @var yii\web\View $this */
/** @var app\models\Incidencia $model */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esDestinatario = $usuario !== null
    && $model->id_usuario_destino !== null
    && (int) $model->id_usuario_destino === (int) $usuario->id_usuario;

$clases = Incidencia::optsClase();
$claseTexto = $clases[$model->clase] ?? (string) $model->clase;

$this->title = Yii::t('app', 'Mensaje / Incidencia');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Bandeja'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $claseTexto;
?>
<div class="incidencia-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($claseTexto) ?></h1>
                <small class="text-secondary"><?= Yii::$app->formatter->asDatetime($model->fecha_hora, 'short') ?></small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(Yii::t('app', 'Bandeja'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?php if ($esAdmin && $model->fecha_aceptacion_moderador === null): ?>
                    <?= Html::a(Yii::t('app', 'Aceptar / Revisar'), ['aceptar', 'id_incidencia' => $model->id_incidencia], [
                        'class' => 'btn btn-primary btn-sm',
                        'data' => ['method' => 'post'],
                    ]) ?>
                <?php endif; ?>
                <?php if ($esAdmin): ?>
                    <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_incidencia' => $model->id_incidencia], ['class' => 'btn btn-warning btn-sm']) ?>
                <?php endif; ?>
                <?php if ($esAdmin || $esDestinatario): ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_incidencia' => $model->id_incidencia], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar este registro de la bandeja?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-2">
                <span class="bubble-badge"><?= Html::encode($claseTexto) ?></span>
                <?php if ($model->fecha_aceptacion_moderador !== null): ?>
                    <span class="badge bg-info"><?= Yii::t('app', 'Revisada') ?></span>
                <?php endif; ?>
            </div>

            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Remitente'),
                        'value' => $model->usuarioOrigen->nombre_completo ?? $model->usuarioOrigen->username ?? Yii::t('app', 'Sistema'),
                    ],
                    [
                        'label' => Yii::t('app', 'Destinatario'),
                        'value' => $model->usuarioDestino->nombre_completo ?? $model->usuarioDestino->username ?? Yii::t('app', 'Moderación / Equipo'),
                    ],
                    [
                        'label' => Yii::t('app', 'Establecimiento'),
                        'value' => $model->negocio->nombre ?? null,
                        'visible' => $model->negocio !== null,
                    ],
                    [
                        'label' => Yii::t('app', 'Localizador de reserva'),
                        'value' => $model->reserva->codigo_localizador ?? null,
                        'visible' => $model->reserva !== null,
                    ],
                    [
                        'attribute' => 'texto',
                        'format' => 'html',
                    ],
                    [
                        'attribute' => 'fecha_lectura',
                        'format' => ['datetime', 'short'],
                        'visible' => $model->fecha_lectura !== null,
                    ],
                    [
                        'attribute' => 'fecha_aceptacion_moderador',
                        'format' => ['datetime', 'short'],
                        'visible' => $model->fecha_aceptacion_moderador !== null,
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>