<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Etiqueta $model */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Etiquetas'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="etiqueta-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_etiqueta' => $model->id_etiqueta], ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_etiqueta' => $model->id_etiqueta], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => Yii::t('app', '¿Eliminar esta etiqueta?'),
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => [
                    'id_etiqueta',
                    'nombre',
                    [
                        'attribute' => 'revisada',
                        'format' => 'raw',
                        'value' => (int) $model->revisada === 1
                            ? '<span class="badge bg-success">' . Yii::t('app', 'Revisada') . '</span>'
                            : '<span class="badge bg-secondary">' . Yii::t('app', 'Pendiente') . '</span>',
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>