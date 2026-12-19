<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Etiqueta $model */

$this->title = Yii::t('app', 'Update Etiqueta: {name}', [
    'name' => $model->id_etiqueta,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Etiquetas'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_etiqueta, 'url' => ['view', 'id_etiqueta' => $model->id_etiqueta]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="etiqueta-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
