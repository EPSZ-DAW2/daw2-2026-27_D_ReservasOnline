<?php
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Usuarios');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Admin'), 'url' => ['/admin/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a(Yii::t('app', 'Nuevo usuario'), ['create'], ['class' => 'btn btn-primary']) ?>
    </div>
    <div class="card">
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_usuario',
                    'username',
                    'email:email',
                    [
                        'attribute' => 'rol',
                        'format' => 'raw',
                        'value' => fn($m) => '<span class="badge bg-info">' . Html::encode($m->rol) . '</span>',
                    ],
                    [
                        'class' => ActionColumn::class,
                        'urlCreator' => fn($action, $model) => [$action, 'id_usuario' => $model->id_usuario],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>