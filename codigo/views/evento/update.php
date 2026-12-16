<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Evento $model */

$this->title = Yii::t('app', 'Update Evento: {name}', [
    'name' => $model->id_evento,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_evento, 'url' => ['view', 'id_evento' => $model->id_evento]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="evento-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
