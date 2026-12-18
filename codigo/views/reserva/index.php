<?php

use app\models\Reserva;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\ReservaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Reservas';
$this->params['breadcrumbs'][] = $this->title;

$badgeClases = [
    Reserva::ESTADO_PENDIENTE => 'bg-warning text-dark',
    Reserva::ESTADO_CONFIRMADA => 'bg-success',
    Reserva::ESTADO_COMPLETADA => 'bg-primary',
    Reserva::ESTADO_CANCELADA_USUARIO => 'bg-secondary',
    Reserva::ESTADO_CANCELADA_NEGOCIO => 'bg-danger',
    Reserva::ESTADO_NO_SHOW => 'bg-dark',
];
?>
<div class="reserva-index">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('+ Nueva Reserva', ['create'], ['class' => 'btn btn-success']) ?>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    [
                        'attribute' => 'codigo_localizador',
                        'format' => 'raw',
                        'value' => fn(Reserva $m) => '<code>' . Html::encode($m->codigo_localizador) . '</code>',
                    ],
                    [
                        'attribute' => 'id_negocio',
                        'label' => 'Negocio',
                        'value' => fn(Reserva $m) => $m->negocio->nombre ?? ('#' . $m->id_negocio),
                    ],
                    [
                        'attribute' => 'id_servicio',
                        'label' => 'Servicio',
                        'value' => fn(Reserva $m) => $m->servicio->nombre ?? ('#' . $m->id_servicio),
                    ],
                    [
                        'attribute' => 'id_usuario',
                        'label' => 'Cliente',
                        'value' => fn(Reserva $m) => $m->usuario->nombreCompleto ?? ('#' . $m->id_usuario),
                    ],
                    [
                        'attribute' => 'fecha_hora_inicio',
                        'label' => 'Inicio',
                        'format' => ['datetime', 'short'],
                    ],
                    'num_plazas',
                    [
                        'attribute' => 'estado',
                        'filter' => Reserva::optsEstado(),
                        'format' => 'raw',
                        'value' => function (Reserva $m) use ($badgeClases) {
                            $clase = $badgeClases[$m->estado] ?? 'bg-secondary';
                            return Html::tag('span', Html::encode($m->displayEstado()), ['class' => "badge $clase"]);
                        },
                    ],
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => function ($action, Reserva $model) {
                            return Url::toRoute([$action, 'id_reserva' => $model->id_reserva]);
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>

</div>