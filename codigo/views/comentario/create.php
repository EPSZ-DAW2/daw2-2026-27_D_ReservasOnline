<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Comentario $model */

$this->title = Yii::t('app', 'Nueva valoración');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Valoraciones'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="comentario-create">

    <h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>