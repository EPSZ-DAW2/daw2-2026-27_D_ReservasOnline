<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Negocio $model */

$this->title = $model->id_negocio;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Negocios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="negocio-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Update'), ['update', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-primary']) ?>
        <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id_negocio' => $model->id_negocio], [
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
            'id_negocio',
            'id_usuario_gestor',
            'id_sector',
            'nombre',
            'slug',
            'descripcion:ntext',
            'direccion',
            'ciudad',
            'codigo_postal',
            'telefono',
            'email_contacto:email',
            'margen_cancelacion',
            'activo',
            'fecha_creacion',
        ],
    ]) ?>

</div>
