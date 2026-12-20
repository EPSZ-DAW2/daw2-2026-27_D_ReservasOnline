<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\models\HorarioSemanal;

/** @var yii\web\View $this */
/** @var app\models\HorarioSemanal $model */

$dias = HorarioSemanal::optsDiaSemana();
$diaTexto = $dias[(int) $model->dia_semana] ?? (string) $model->dia_semana;

$this->title = Yii::t('app', 'Franja horaria ({dia})', ['dia' => $diaTexto]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Horarios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="horario-view">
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
                <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_horario_semanal' => $model->id_horario_semanal], ['class' => 'btn btn-primary btn-sm']) ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_horario_semanal' => $model->id_horario_semanal], [
                    'class' => 'btn btn-danger btn-sm',
                    'data' => [
                        'method' => 'post',
                        'confirm' => Yii::t('app', '¿Eliminar esta franja horaria?'),
                    ],
                ]) ?>
            </div>
        </div>

        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-0'],
                'attributes' => [
                    [
                        'label' => Yii::t('app', 'Establecimiento'),
                        'value' => $model->negocio->nombre ?? Yii::t('app', 'No indicado'),
                    ],
                    [
                        'label' => Yii::t('app', 'Recurso asociado'),
                        'value' => $model->recurso->nombre ?? Yii::t('app', 'Todo el establecimiento'),
                    ],
                    [
                        'label' => Yii::t('app', 'Día de la semana'),
                        'value' => $diaTexto,
                    ],
                    [
                        'attribute' => 'hora_apertura',
                        'value' => substr((string) $model->hora_apertura, 0, 5),
                    ],
                    [
                        'attribute' => 'hora_cierre',
                        'value' => substr((string) $model->hora_cierre, 0, 5),
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>