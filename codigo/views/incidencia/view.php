<?php
use yii\helpers\Html;
use yii\helpers\HtmlPurifier;
use yii\widgets\DetailView;

$this->title = Yii::t('app', 'Incidencia #{id}', ['id' => $model->id_incidencia]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Incidencias'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esDestinatario = $usuario && $model->id_usuario_destino !== null && (int) $model->id_usuario_destino === (int) $usuario->id_usuario;
$puedeMarcarLeida = $esDestinatario || ($esAdmin && $model->id_usuario_destino === null);
?>
<div class="incidencia-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($puedeMarcarLeida && !$model->esLeida): ?>
                <?= Html::a(Yii::t('app', 'Marcar leída'), ['marcar-leida', 'id_incidencia' => $model->id_incidencia], [
                    'class' => 'btn btn-outline-primary',
                    'data' => ['method' => 'post'],
                ]) ?>
            <?php endif; ?>
            <?php if ($esAdmin && $model->fecha_aceptacion_moderador === null): ?>
                <?= Html::a(Yii::t('app', 'Aceptar / Revisada'), ['aceptar', 'id_incidencia' => $model->id_incidencia], [
                    'class' => 'btn btn-success',
                    'data' => ['method' => 'post'],
                ]) ?>
            <?php endif; ?>
            <?php if ($esAdmin): ?>
                <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_incidencia' => $model->id_incidencia], ['class' => 'btn btn-outline-secondary']) ?>
            <?php endif; ?>
            <?php if ($esAdmin || $esDestinatario): ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_incidencia' => $model->id_incidencia], [
                    'class' => 'btn btn-danger',
                    'data' => ['confirm' => Yii::t('app', '¿Eliminar este registro?'), 'method' => 'post'],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => [
                    'id_incidencia',
                    'clase',
                    [
                        'attribute' => 'texto',
                        'format' => 'raw',
                        'value' => HtmlPurifier::process((string) $model->texto),
                    ],
                    'id_negocio',
                    'id_reserva',
                    'id_comentario',
                    'fecha_lectura',
                    'fecha_aceptacion_moderador',
                ],
            ]) ?>
        </div>
    </div>
</div>