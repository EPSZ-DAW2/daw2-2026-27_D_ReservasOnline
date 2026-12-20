<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar reserva {cod}', ['cod' => $model->codigo_localizador]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reservas'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="reserva-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>