<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Registros de Log');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Admin'), 'url' => ['/admin/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="log-index">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_log',
                    'fecha_hora',
                    'nivel',
                    'modulo',
                    'descripcion',
                    [
                        'class' => ActionColumn::class,
                        'template' => '{view}',
                        'urlCreator' => fn($action, $model) => [$action, 'id_log' => $model->id_log],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>