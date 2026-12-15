<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Guardar Idioma';
$this->params['breadcrumbs'][] = ['label' => 'Idiomas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ro-admin-card">
    <h1 class="h4 fw-bold mb-3"><?= Html::encode($this->title) ?></h1>
    <?= Html::beginForm(['guardar'], 'post', ['class' => 'row g-3']) ?>
        <div class="col-md-4">
            <label class="form-label" for="codigo">Código ISO (ej. es, en, gl)</label>
            <?= Html::textInput('codigo', $actual['codigo'], ['id' => 'codigo', 'class' => 'form-control', 'required' => true, 'maxlength' => 5]) ?>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="nombre">Nombre del idioma</label>
            <?= Html::textInput('nombre', $actual['nombre'], ['id' => 'nombre', 'class' => 'form-control', 'required' => true]) ?>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <div class="form-check mb-2">
                <?= Html::checkbox('activo', (bool)$actual['activo'], ['class' => 'form-check-input', 'id' => 'idioma_activo']) ?>
                <label class="form-check-label" for="idioma_activo">Activo</label>
            </div>
        </div>
        <div class="col-12 d-flex gap-2">
            <?= Html::submitButton('Guardar idioma', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    <?= Html::endForm() ?>
</div>
