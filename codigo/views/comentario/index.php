<?php

use app\models\Comentario;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\ComentarioSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var app\models\Usuario|null $usuario */

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();

$this->title = Yii::t('app', 'Valoraciones');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="comentario-index">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>

        <?php if (!Yii::$app->user->isGuest): ?>
            <?= Html::a(
                Yii::t('app', 'Nueva valoración'),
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
                            'attribute' => 'id_negocio',
                            'label' => Yii::t('app', 'Establecimiento'),
                            'value' => function (Comentario $model) {
                                return $model->negocio->nombre ?? Yii::t('app', 'No disponible');
                            },
                        ],
                        [
                            'attribute' => 'id_usuario',
                            'label' => Yii::t('app', 'Autor'),
                            'value' => function (Comentario $model) {
                                return $model->usuario->nombre_completo
                                    ?? $model->usuario->username
                                    ?? Yii::t('app', 'Usuario');
                            },
                        ],
                        [
                            'attribute' => 'puntuacion',
                            'label' => Yii::t('app', 'Valoración'),
                            'format' => 'raw',
                            'value' => function (Comentario $model) {
                                if ($model->puntuacion !== null) {
                                    return Html::tag('span', Yii::t('app', '{n} / 5', ['n' => (int) $model->puntuacion]), [
                                        'class' => 'badge bg-warning text-dark',
                                    ]);
                                }
                                return Html::tag('span', Yii::t('app', 'Respuesta'), [
                                    'class' => 'badge bg-info',
                                ]);
                            },
                            'filter' => [
                                5 => '5 / 5',
                                4 => '4 / 5',
                                3 => '3 / 5',
                                2 => '2 / 5',
                                1 => '1 / 5',
                            ],
                        ],
                        [
                            'attribute' => 'texto',
                            'label' => Yii::t('app', 'Comentario'),
                            'value' => function (Comentario $model) {
                                return StringHelper::truncateWords($model->texto, 15, '...');
                            },
                        ],
                        [
                            'attribute' => 'fecha_creacion',
                            'label' => Yii::t('app', 'Fecha'),
                            'format' => ['datetime', 'short'],
                        ],
                        [
                            'attribute' => 'bloqueado',
                            'label' => Yii::t('app', 'Estado'),
                            'format' => 'raw',
                            'visible' => $esAdmin,
                            'value' => function (Comentario $model) {
                                return (int) $model->bloqueado === 1
                                    ? Html::tag('span', Yii::t('app', 'Bloqueado'), ['class' => 'badge bg-danger'])
                                    : Html::tag('span', Yii::t('app', 'Visible'), ['class' => 'badge bg-success']);
                            },
                            'filter' => [
                                0 => Yii::t('app', 'Visible'),
                                1 => Yii::t('app', 'Bloqueado'),
                            ],
                        ],
                        [
                            'class' => ActionColumn::class,
                            'header' => Yii::t('app', 'Acciones'),
                            'urlCreator' => function ($action, Comentario $model, $key, $index, $column) {
                                return Url::toRoute([$action, 'id_comentario' => $model->id_comentario]);
                            },
                            'visibleButtons' => [
                                'view' => true,
                                'update' => function (Comentario $model) use ($esAdmin) {
                                    return $esAdmin;
                                },
                                'delete' => function (Comentario $model) use ($esAdmin) {
                                    return $esAdmin;
                                },
                            ],
                        ],
                    ],
                ]); ?>
            </div>
        </div>
    </div>

</div>