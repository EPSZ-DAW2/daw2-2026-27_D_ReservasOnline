<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Evento $model */

$this->title = Yii::t('app', 'Nuevo evento');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Eventos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="evento-create">

    <h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>