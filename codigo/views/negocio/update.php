<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar negocio: {nombre}', ['nombre' => $model->nombre]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Negocios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nombre, 'url' => ['view', 'id_negocio' => $model->id_negocio]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Editar');
?>
<div class="negocio-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>