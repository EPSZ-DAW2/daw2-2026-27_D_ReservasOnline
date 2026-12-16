<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */

$this->title = Yii::t('app', 'Create Negocio');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Negocios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="negocio-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
