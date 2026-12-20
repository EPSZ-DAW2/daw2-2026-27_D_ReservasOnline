<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\PagoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Pagos');
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="pago-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <?php if ($esAdmin): ?>
            <?= Html::a(Yii::t('app', 'Registrar pago'), ['create'], ['class' => 'btn btn-primary']) ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_pago',
                    'id_reserva',
                    'metodo_pago',
                    'tipo_cobro',
                    [
                        'attribute' => 'importe',
                        'value' => fn($m) => number_format((float) $m->importe, 2) . ' ' . Html::encode($m->moneda),
                    ],
                    [
                        'attribute' => 'estado_pago',
                        'format' => 'raw',
                        'value' => fn($m) => '<span class="badge bg-info">' . Html::encode($m->estado_pago) . '</span>',
                    ],
                    'referencia_pasarela',
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_pago' => $model->id_pago],
                        'visibleButtons' => [
                            'update' => $esAdmin,
                            'delete' => $esAdmin,
                        ],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>