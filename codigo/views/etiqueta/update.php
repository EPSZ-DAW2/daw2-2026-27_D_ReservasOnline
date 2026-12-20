<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar etiqueta: {nombre}', ['nombre' => $model->nombre]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Etiquetas'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nombre, 'url' => ['view', 'id_etiqueta' => $model->id_etiqueta]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Editar');
?>
<div class="etiqueta-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>