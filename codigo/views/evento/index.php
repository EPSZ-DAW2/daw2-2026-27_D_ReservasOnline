<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\EventoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Eventos');
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esGestorOAdmin = $usuario && ($usuario->esGestor() || $usuario->esAdministrador());
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="evento-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Descubre actividades y reserva tus entradas.') ?></p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($esGestorOAdmin): ?>
                <?= Html::a(Yii::t('app', 'Validar QR'), ['validar-qr'], ['class' => 'btn btn-outline-primary']) ?>
                <?= Html::a(Yii::t('app', 'Crear evento'), ['create'], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'titulo',
                    [
                        'attribute' => 'id_negocio',
                        'label' => Yii::t('app', 'Negocio'),
                        'value' => fn($m) => $m->negocio->nombre ?? ('#' . $m->id_negocio),
                    ],
                    'fecha_inicio',
                    [
                        'attribute' => 'precio_entrada',
                        'value' => fn($m) => (float) $m->precio_entrada > 0 ? number_format((float) $m->precio_entrada, 2) . ' €' : Yii::t('app', 'Gratis'),
                    ],
                    [
                        'label' => Yii::t('app', 'Plazas libres'),
                        'format' => 'raw',
                        'value' => fn($m) => '<span class="badge bg-info">' . (int) $m->getPlazasDisponibles() . '</span>',
                    ],
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_evento' => $model->id_evento],
                        'visibleButtons' => [
                            'update' => fn($m) => $esAdmin || ($usuario && $m->negocio && (int) $m->negocio->id_usuario_gestor === (int) $usuario->id_usuario),
                            'delete' => fn($m) => $esAdmin || ($usuario && $m->negocio && (int) $m->negocio->id_usuario_gestor === (int) $usuario->id_usuario),
                        ],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>