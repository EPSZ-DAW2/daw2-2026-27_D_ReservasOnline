<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\HorarioSemanalSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var yii\data\ActiveDataProvider $excepcionesProvider */

$this->title = Yii::t('app', 'Horarios y excepciones');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="horario-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a(Yii::t('app', 'Nueva excepción'), ['create-excepcion'], ['class' => 'btn btn-outline-primary']) ?>
            <?= Html::a(Yii::t('app', 'Nueva franja horaria'), ['create'], ['class' => 'btn btn-primary']) ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold"><?= Yii::t('app', 'Horario semanal') ?></div>
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_horario_semanal',
                    [
                        'attribute' => 'id_negocio',
                        'value' => fn($m) => $m->negocio->nombre ?? ('#' . $m->id_negocio),
                    ],
                    'dia_semana',
                    'hora_apertura',
                    'hora_cierre',
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_horario_semanal' => $model->id_horario_semanal],
                    ],
                ],
            ]) ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold"><?= Yii::t('app', 'Excepciones de calendario') ?></div>
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $excepcionesProvider,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'fecha',
                    [
                        'attribute' => 'id_negocio',
                        'value' => fn($m) => $m->negocio->nombre ?? ('#' . $m->id_negocio),
                    ],
                    [
                        'attribute' => 'cerrado',
                        'format' => 'raw',
                        'value' => fn($m) => (int) $m->cerrado === 1
                            ? '<span class="badge bg-danger">' . Yii::t('app', 'Cerrado') . '</span>'
                            : '<span class="badge bg-info">' . Yii::t('app', 'Horario especial') . '</span>',
                    ],
                    'hora_apertura_especial',
                    'hora_cierre_especial',
                    'motivo',
                    [
                        'label' => '',
                        'format' => 'raw',
                        'value' => fn($m) => Html::a(Yii::t('app', 'Eliminar'), ['delete-excepcion', 'id_excepcion_calendario' => $m->id_excepcion_calendario], [
                            'class' => 'btn btn-sm btn-outline-danger',
                            'data' => ['confirm' => Yii::t('app', '¿Eliminar esta excepción?'), 'method' => 'post'],
                        ]),
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>