<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Evento $model */

$this->title = Yii::t('app', 'Editar evento: {name}', [
    'name' => $model->titulo,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = [
    'label' => $model->titulo,
    'url' => ['view', 'id_evento' => $model->id_evento],
];
$this->params['breadcrumbs'][] = Yii::t('app', 'Editar');
?>
<div class="evento-update">

    <h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>