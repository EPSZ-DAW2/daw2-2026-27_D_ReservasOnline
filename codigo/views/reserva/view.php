<?php
use app\models\Reserva;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = Yii::t('app', 'Reserva {cod}', ['cod' => $model->codigo_localizador]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reservas'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esGestorPropio = $usuario && $model->negocio && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
$esActiva = in_array((int) $model->estado, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA], true);
?>
<div class="reserva-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a(Yii::t('app', 'Justificante'), ['justificante', 'id_reserva' => $model->id_reserva], ['class' => 'btn btn-outline-primary', 'target' => '_blank']) ?>
            <?php if ((int) $model->estado === Reserva::ESTADO_PENDIENTE): ?>
                <?= Html::a(Yii::t('app', 'Pagar ahora'), ['/pago/create', 'id_reserva' => $model->id_reserva], ['class' => 'btn btn-success']) ?>
            <?php endif; ?>
            <?php if ((int) $model->estado === Reserva::ESTADO_COMPLETADA && (int) $model->id_usuario === (int) $usuario->id_usuario): ?>
                <?= Html::a(Yii::t('app', 'Valorar'), ['/comentario/create', 'id_reserva' => $model->id_reserva], ['class' => 'btn btn-outline-info']) ?>
            <?php endif; ?>
            <?php if ($esActiva): ?>
                <?= Html::a(Yii::t('app', 'Cancelar'), ['cancelar', 'id_reserva' => $model->id_reserva], [
                    'class' => 'btn btn-outline-warning',
                    'data' => ['confirm' => Yii::t('app', '¿Seguro que deseas cancelar esta reserva?'), 'method' => 'post'],
                ]) ?>
            <?php endif; ?>
            <?php if ($esAdmin || $esGestorPropio): ?>
                <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_reserva' => $model->id_reserva], ['class' => 'btn btn-outline-secondary']) ?>
            <?php endif; ?>
            <?php if ($esAdmin): ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_reserva' => $model->id_reserva], [
                    'class' => 'btn btn-danger',
                    'data' => ['confirm' => Yii::t('app', '¿Eliminar esta reserva?'), 'method' => 'post'],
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
                    'codigo_localizador',
                    'id_negocio',
                    'id_servicio',
                    'id_recurso',
                    'fecha_hora_inicio',
                    'fecha_hora_fin',
                    'num_plazas',
                    'estado',
                    'notas_cliente:ntext',
                    'fecha_cancelacion',
                    'motivo_cancelacion',
                ],
            ]) ?>
        </div>
    </div>
</div>