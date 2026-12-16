<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */

$this->title = Yii::t('app', 'Update Negocio: {name}', [
    'name' => $model->id_negocio,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Negocios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_negocio, 'url' => ['view', 'id_negocio' => $model->id_negocio]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="negocio-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
