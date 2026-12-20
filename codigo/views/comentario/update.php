<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Comentario $model */

$this->title = Yii::t('app', 'Editar valoración');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Valoraciones'), 'url' => ['index']];
$this->params['breadcrumbs'][] = [
    'label' => Yii::t('app', 'Detalle de valoración'),
    'url' => ['view', 'id_comentario' => $model->id_comentario],
];
$this->params['breadcrumbs'][] = Yii::t('app', 'Editar');
?>
<div class="comentario-update">

    <h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>