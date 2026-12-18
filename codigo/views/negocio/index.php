<?php

use app\models\Negocio;
use app\models\Sector;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ListView;

/** @var yii\web\View $this */
/** @var app\models\NegocioSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Negocios';
$this->params['breadcrumbs'][] = $this->title;

$sectores = ArrayHelper::map(Sector::find()->orderBy('nombre')->all(), 'id_sector', 'nombre');
?>
<div class="negocio-index">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('+ Nuevo Negocio', ['create'], ['class' => 'btn btn-success']) ?>
    </div>

    <!-- Barra de filtros -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <?= Html::beginForm(['index'], 'get', ['class' => 'row g-2 align-items-end']) ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Nombre</label>
                    <?= Html::activeTextInput($searchModel, 'nombre', ['class' => 'form-control', 'placeholder' => 'Buscar por nombre...']) ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Ciudad</label>
                    <?= Html::activeTextInput($searchModel, 'ciudad', ['class' => 'form-control', 'placeholder' => 'Ej. Zamora']) ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Sector</label>
                    <?= Html::activeDropDownList($searchModel, 'id_sector', $sectores, [
                        'class' => 'form-select',
                        'prompt' => 'Todos los sectores',
                    ]) ?>
                </div>
                <div class="col-md-2 d-grid gap-1">
                    <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- Listado en tarjetas -->
    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'options' => ['class' => 'row g-4'],
        'itemOptions' => ['class' => 'col-md-6 col-lg-4'],
        'layout' => "{summary}\n<div class=\"row g-4\">{items}</div>\n<div class=\"mt-4\">{pager}</div>",
        'summaryOptions' => ['class' => 'col-12 text-body-secondary small mb-2'],
        'itemView' => function (Negocio $model) {
            $badgeEstado = $model->activo
                ? '<span class="badge bg-success">Activo</span>'
                : '<span class="badge bg-secondary">Inactivo</span>';

            return '
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-primary-subtle text-primary-emphasis">'
                            . Html::encode($model->sector->nombre ?? 'Sin sector') . '
                        </span>'
                        . $badgeEstado . '
                    </div>
                    <h2 class="h5 card-title fw-bold mb-1">' . Html::encode($model->nombre) . '</h2>
                    <p class="text-body-secondary small mb-2">'
                        . Html::encode($model->direccion . ', ' . $model->ciudad) . '
                    </p>
                    <p class="card-text small flex-grow-1">'
                        . Html::encode(mb_strimwidth((string)$model->descripcion, 0, 120, '...')) . '
                    </p>
                    <div class="d-flex gap-2 mt-3">
                        ' . Html::a('Ver ficha', ['view', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-primary btn-sm flex-grow-1']) . '
                        ' . Html::a('Editar', ['update', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-outline-secondary btn-sm']) . '
                    </div>
                </div>
            </div>';
        },
    ]) ?>

</div>