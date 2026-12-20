<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\ComentarioSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Comentarios y Valoraciones');
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
?>
<div class="comentario-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Opiniones publicadas sobre los establecimientos.') ?></p>
        </div>
        <?php if ($esAdmin): ?>
            <?= Html::a(Yii::t('app', 'Nuevo comentario'), ['create'], ['class' => 'btn btn-primary']) ?>
        <?php elseif (Yii::$app->user->isGuest): ?>
            <span class="bubble-badge"><?= Yii::t('app', 'Inicia sesión para valorar reservas o denunciar') ?></span>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_comentario',
                    [
                        'attribute' => 'id_negocio',
                        'label' => Yii::t('app', 'Negocio'),
                        'value' => fn($m) => $m->negocio->nombre ?? ('#' . $m->id_negocio),
                    ],
                    [
                        'attribute' => 'puntuacion',
                        'format' => 'raw',
                        'value' => fn($m) => $m->puntuacion !== null
                            ? '<span class="badge bg-info">' . (int) $m->puntuacion . ' / 5</span>'
                            : '<span class="badge bg-secondary">' . Yii::t('app', 'Respuesta') . '</span>',
                    ],
                    [
                        'attribute' => 'texto',
                        'value' => fn($m) => \yii\helpers\StringHelper::truncate((string) $m->texto, 80),
                    ],
                    [
                        'attribute' => 'bloqueado',
                        'visible' => $esAdmin,
                        'format' => 'raw',
                        'value' => fn($m) => (int) $m->bloqueado === 1
                            ? '<span class="badge bg-danger">' . Yii::t('app', 'Bloqueado') . '</span>'
                            : '<span class="badge bg-success">' . Yii::t('app', 'Visible') . '</span>',
                    ],
                    'fecha_creacion',
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_comentario' => $model->id_comentario],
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