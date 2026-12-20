<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar patrocinador');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Patrocinadores'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="patrocinador-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>