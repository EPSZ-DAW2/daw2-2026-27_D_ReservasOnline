<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Bandeja de incidencias');
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="incidencia-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a(Yii::t('app', 'Nueva consulta / denuncia'), ['create'], ['class' => 'btn btn-primary']) ?>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_incidencia',
                    [
                        'attribute' => 'clase',
                        'format' => 'raw',
                        'value' => fn($m) => '<span class="badge bg-info">' . Html::encode($m->clase) . '</span>',
                    ],
                    [
                        'attribute' => 'texto',
                        'value' => fn($m) => \yii\helpers\StringHelper::truncate(strip_tags((string) $m->texto), 70),
                    ],
                    [
                        'attribute' => 'fecha_lectura',
                        'format' => 'raw',
                        'value' => fn($m) => $m->fecha_lectura
                            ? '<span class="badge bg-secondary">' . Yii::t('app', 'Leída') . '</span>'
                            : '<span class="badge bg-warning text-dark">' . Yii::t('app', 'Pendiente') . '</span>',
                    ],
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_incidencia' => $model->id_incidencia],
                        'visibleButtons' => [
                            'update' => $esAdmin,
                            'delete' => fn($m) => $esAdmin || ($usuario && (int) $m->id_usuario_destino === (int) $usuario->id_usuario),
                        ],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>