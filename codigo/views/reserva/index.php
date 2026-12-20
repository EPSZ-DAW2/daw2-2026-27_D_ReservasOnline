<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Reservas');
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esGestor = $usuario && $usuario->esGestor();
?>
<div class="reserva-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a(Yii::t('app', 'Lista de espera'), ['apuntarse-espera'], ['class' => 'btn btn-outline-primary']) ?>
            <?= Html::a(Yii::t('app', 'Nueva reserva'), ['create'], ['class' => 'btn btn-primary']) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'codigo_localizador',
                    [
                        'attribute' => 'id_negocio',
                        'value' => fn($m) => $m->negocio->nombre ?? ('#' . $m->id_negocio),
                    ],
                    'fecha_hora_inicio',
                    'num_plazas',
                    [
                        'attribute' => 'estado',
                        'format' => 'raw',
                        'value' => fn($m) => '<span class="badge bg-info">' . Html::encode($m->estado) . '</span>',
                    ],
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_reserva' => $model->id_reserva],
                        'visibleButtons' => [
                            'update' => fn($m) => $esAdmin || ($esGestor && $m->negocio && (int) $m->negocio->id_usuario_gestor === (int) $usuario->id_usuario),
                            'delete' => $esAdmin,
                        ],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>