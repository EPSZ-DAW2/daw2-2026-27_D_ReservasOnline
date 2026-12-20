<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar evento: {titulo}', ['titulo' => $model->titulo]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->titulo, 'url' => ['view', 'id_evento' => $model->id_evento]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Editar');
?>
<div class="evento-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>