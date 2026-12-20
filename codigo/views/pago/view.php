<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Pago $model */

$this->title = Yii::t('app', 'Pago #{id}', ['id' => $model->id_pago]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Pagos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esGestor = $usuario && (
    ($model->reserva && $model->reserva->negocio && (int) $model->reserva->negocio->id_usuario_gestor === (int) $usuario->id_usuario)
);
if (!$esGestor && $usuario && $model->id_reserva === null) {
    foreach ($model->asistenteEventos as $asistente) {
        if ($asistente->evento && $asistente->evento->negocio && (int) $asistente->evento->negocio->id_usuario_gestor === (int) $usuario->id_usuario) {
            $esGestor = true;
            break;
        }
    }
}
?>
<div class="pago-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex flex-wrap gap-2">
            <?php if (($esAdmin || $esGestor) && $model->isEstadoPagoPagado()): ?>
                <?= Html::a(Yii::t('app', 'Reembolso total'), ['reembolsar', 'id_pago' => $model->id_pago, 'parcial' => 0], [
                    'class' => 'btn btn-outline-warning',
                    'data' => ['confirm' => Yii::t('app', '¿Registrar reembolso total?'), 'method' => 'post'],
                ]) ?>
                <?= Html::a(Yii::t('app', 'Reembolso parcial'), ['reembolsar', 'id_pago' => $model->id_pago, 'parcial' => 1], [
                    'class' => 'btn btn-outline-secondary',
                    'data' => ['confirm' => Yii::t('app', '¿Registrar reembolso parcial?'), 'method' => 'post'],
                ]) ?>
            <?php endif; ?>
            <?php if ($esAdmin): ?>
                <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_pago' => $model->id_pago], ['class' => 'btn btn-primary']) ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_pago' => $model->id_pago], [
                    'class' => 'btn btn-danger',
                    'data' => ['confirm' => Yii::t('app', '¿Eliminar este pago?'), 'method' => 'post'],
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
                    'id_pago',
                    'id_reserva',
                    'metodo_pago',
                    'tipo_cobro',
                    'importe',
                    'moneda',
                    'referencia_pasarela',
                    'estado_pago',
                    'fecha_hora',
                ],
            ]) ?>
        </div>
    </div>
</div>