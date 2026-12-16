<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Incidencia $model */

$this->title = Yii::t('app', 'Update Incidencia: {name}', [
    'name' => $model->id_incidencia,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Incidencias'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_incidencia, 'url' => ['view', 'id_incidencia' => $model->id_incidencia]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="incidencia-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
