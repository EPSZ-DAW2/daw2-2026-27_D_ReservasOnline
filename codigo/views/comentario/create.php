<?php
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Comentario $model */

$esRespuesta = $model->scenario === \app\models\Comentario::SCENARIO_RESPONDER;
$this->title = $esRespuesta ? Yii::t('app', 'Responder comentario') : Yii::t('app', 'Publicar valoración');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Comentarios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="comentario-create">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>