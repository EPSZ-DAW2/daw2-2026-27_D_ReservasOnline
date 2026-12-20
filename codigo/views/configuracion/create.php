<?php
// create.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Nueva configuración');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Configuración'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="configuracion-create">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>