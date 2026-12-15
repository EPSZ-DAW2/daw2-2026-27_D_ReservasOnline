<?php

declare(strict_types=1);

use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Ubicaciones', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ro-admin-card">
    <div class="ro-admin-header">
        <h1 class="h4 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a('Ver ficha pública', ['/ubicaciones/ver', 'id' => $model->id_negocio], ['class' => 'btn btn-outline-info btn-sm']) ?>
            <?= Html::a('Editar', ['update', 'id' => $model->id_negocio], ['class' => 'btn btn-primary btn-sm']) ?>
            <?= Html::a('Eliminar', ['delete', 'id' => $model->id_negocio], ['class' => 'btn btn-danger btn-sm', 'data-method' => 'post', 'data-confirm' => '¿Eliminar esta ubicación?']) ?>
        </div>
    </div>

    <?= DetailView::widget([
        'model' => $model,
        'options' => ['class' => 'table table-bordered align-middle mb-0'],
        'attributes' => [
            'id_negocio',
            'nombre',
            'slug',
            ['label' => 'Sector', 'value' => $model->sector->nombre ?? '-'],
            ['label' => 'Gestor', 'value' => $model->gestor ? $model->gestor->getNombreCompleto() : '-'],
            'direccion',
            'ciudad',
            'codigo_postal',
            'telefono',
            'email_contacto',
            'margen_cancelacion',
            ['label' => 'Estado', 'value' => $model->activo ? 'Visible / Activa' : 'Oculta / Inactiva'],
            'descripcion:ntext',
        ],
    ]) ?>
</div>
