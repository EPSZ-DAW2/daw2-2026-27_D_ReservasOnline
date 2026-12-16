<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Patrocinador $model */

$this->title = $model->id_patrocinador;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Patrocinadors'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="patrocinador-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Update'), ['update', 'id_patrocinador' => $model->id_patrocinador], ['class' => 'btn btn-primary']) ?>
        <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id_patrocinador' => $model->id_patrocinador], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => Yii::t('app', 'Are you sure you want to delete this item?'),
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id_patrocinador',
            'nif_cif',
            'razon_social',
            'telefono_comercial',
            'web_url:url',
            'fecha_alta',
        ],
    ]) ?>

</div>
