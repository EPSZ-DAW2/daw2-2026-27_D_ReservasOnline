<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Patrocinador $model */

$this->title = Yii::t('app', 'Update Patrocinador: {name}', [
    'name' => $model->id_patrocinador,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Patrocinadors'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_patrocinador, 'url' => ['view', 'id_patrocinador' => $model->id_patrocinador]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="patrocinador-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
