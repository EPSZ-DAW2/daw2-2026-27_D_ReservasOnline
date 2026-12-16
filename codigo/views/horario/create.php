<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\HorarioSemanal $model */

$this->title = Yii::t('app', 'Create Horario Semanal');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Horario Semanals'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="horario-semanal-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
