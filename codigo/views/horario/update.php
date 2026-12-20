<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar franja horaria #{id}', ['id' => $model->id_horario_semanal]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Horarios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="horario-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>