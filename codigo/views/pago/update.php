<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar pago #{id}', ['id' => $model->id_pago]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Pagos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => '#' . $model->id_pago, 'url' => ['view', 'id_pago' => $model->id_pago]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Editar');
?>
<div class="pago-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>