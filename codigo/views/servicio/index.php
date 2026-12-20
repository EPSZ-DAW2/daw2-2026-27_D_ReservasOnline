<?php
// index.php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Servicios');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="servicio-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a(Yii::t('app', 'Nuevo servicio'), ['create'], ['class' => 'btn btn-primary']) ?>
    </div>
    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_servicio',
                    'nombre',
                    [
                        'attribute' => 'id_negocio',
                        'value' => fn($m) => $m->negocio->nombre ?? ('#' . $m->id_negocio),
                    ],
                    'duracion_minutos',
                    [
                        'attribute' => 'precio',
                        'value' => fn($m) => number_format((float) $m->precio, 2) . ' €',
                    ],
                    [
                        'attribute' => 'activo',
                        'format' => 'raw',
                        'value' => fn($m) => (int) $m->activo === 1
                            ? '<span class="badge bg-success">' . Yii::t('app', 'Activo') . '</span>'
                            : '<span class="badge bg-secondary">' . Yii::t('app', 'Inactivo') . '</span>',
                    ],
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_servicio' => $model->id_servicio],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>