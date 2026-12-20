<?php

use app\models\Evento;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\EventoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var app\models\Usuario|null $usuario */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$puedeCrear = $usuario !== null && ($esAdmin || $usuario->esGestor());

$this->title = Yii::t('app', 'Eventos');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="evento-index">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>

        <?php if ($puedeCrear): ?>
            <?= Html::a(
                Yii::t('app', 'Nuevo evento'),
                ['create'],
                ['class' => 'btn btn-primary btn-sm']
            ) ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel,
                    'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                    'columns' => [
                        ['class' => 'yii\grid\SerialColumn'],

                        [
                            'attribute' => 'titulo',
                            'label' => Yii::t('app', 'Evento'),
                        ],
                        [
                            'attribute' => 'id_negocio',
                            'label' => Yii::t('app', 'Establecimiento'),
                            'value' => function (Evento $model) {
                                return $model->negocio->nombre ?? Yii::t('app', 'No indicado');
                            },
                        ],
                        [
                            'attribute' => 'fecha_inicio',
                            'label' => Yii::t('app', 'Inicio'),
                            'format' => ['datetime', 'short'],
                        ],
                        [
                            'attribute' => 'aforo_total',
                            'label' => Yii::t('app', 'Aforo'),
                        ],
                        [
                            'attribute' => 'precio_entrada',
                            'label' => Yii::t('app', 'Precio'),
                            'format' => 'raw',
                            'value' => function (Evento $model) {
                                $precio = (float) $model->precio_entrada;
                                if ($precio > 0) {
                                    return Yii::$app->formatter->asDecimal($precio, 2) . ' €';
                                }
                                return Html::tag('span', Yii::t('app', 'Gratuito'), ['class' => 'badge bg-success']);
                            },
                        ],
                        [
                            'attribute' => 'activo',
                            'label' => Yii::t('app', 'Estado'),
                            'format' => 'raw',
                            'visible' => $esAdmin,
                            'value' => function (Evento $model) {
                                return $model->isActivo()
                                    ? Html::tag('span', Yii::t('app', 'Activo'), ['class' => 'badge bg-success'])
                                    : Html::tag('span', Yii::t('app', 'Inactivo'), ['class' => 'badge bg-secondary']);
                            },
                            'filter' => [
                                1 => Yii::t('app', 'Activo'),
                                0 => Yii::t('app', 'Inactivo'),
                            ],
                        ],
                        [
                            'class' => ActionColumn::class,
                            'header' => Yii::t('app', 'Acciones'),
                            'urlCreator' => function ($action, Evento $model, $key, $index, $column) {
                                return Url::toRoute([$action, 'id_evento' => $model->id_evento]);
                            },
                            'visibleButtons' => [
                                'view' => true,
                                'update' => function (Evento $model) use ($usuario, $esAdmin) {
                                    return $esAdmin || (
                                        $usuario !== null
                                        && $model->negocio !== null
                                        && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario
                                    );
                                },
                                'delete' => function (Evento $model) use ($usuario, $esAdmin) {
                                    return $esAdmin || (
                                        $usuario !== null
                                        && $model->negocio !== null
                                        && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario
                                    );
                                },
                            ],
                        ],
                    ],
                ]); ?>
            </div>
        </div>
    </div>

</div>