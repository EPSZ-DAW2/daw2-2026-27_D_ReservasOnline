<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Recurso $model */

$this->title = Yii::t('app', 'Update Recurso: {name}', [
    'name' => $model->id_recurso,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Recursos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_recurso, 'url' => ['view', 'id_recurso' => $model->id_recurso]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="recurso-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
