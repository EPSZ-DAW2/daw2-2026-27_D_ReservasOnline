<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar incidencia #{id}', ['id' => $model->id_incidencia]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Incidencias'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="incidencia-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>