<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar servicio: {nombre}', ['nombre' => $model->nombre]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Servicios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="servicio-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>