<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\EtiquetaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Etiquetas');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Admin'), 'url' => ['/admin/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="etiqueta-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a(Yii::t('app', 'Nueva etiqueta'), ['create'], ['class' => 'btn btn-primary']) ?>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_etiqueta',
                    'nombre',
                    [
                        'attribute' => 'revisada',
                        'format' => 'raw',
                        'value' => fn($m) => (int) $m->revisada === 1
                            ? '<span class="badge bg-success">' . Yii::t('app', 'Revisada') . '</span>'
                            : '<span class="badge bg-secondary">' . Yii::t('app', 'Pendiente') . '</span>',
                    ],
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_etiqueta' => $model->id_etiqueta],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>