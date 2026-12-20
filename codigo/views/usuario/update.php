<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar perfil: {username}', ['username' => $model->username]);
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>