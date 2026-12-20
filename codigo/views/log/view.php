<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = Yii::t('app', 'Log #{id}', ['id' => $model->id_log]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Logs'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="log-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a(Yii::t('app', 'Volver'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <div class="card">
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => ['id_log', 'fecha_hora', 'nivel', 'modulo', 'descripcion:ntext'],
            ]) ?>
        </div>
    </div>
</div>