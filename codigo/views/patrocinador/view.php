<?php
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Patrocinador $model */
/** @var yii\data\ActiveDataProvider $anunciosProvider */

$this->title = $model->razon_social ?? ('Patrocinador #' . $model->id_patrocinador);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Patrocinadores'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="patrocinador-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a(Yii::t('app', 'Crear anuncio'), ['crear-anuncio', 'id_patrocinador' => $model->id_patrocinador], ['class' => 'btn btn-primary']) ?>
            <?= Html::a(Yii::t('app', 'Editar perfil'), ['update', 'id_patrocinador' => $model->id_patrocinador], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_patrocinador' => $model->id_patrocinador], [
                'class' => 'btn btn-danger',
                'data' => ['confirm' => Yii::t('app', '¿Eliminar este perfil de patrocinador?'), 'method' => 'post'],
            ]) ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold"><?= Yii::t('app', 'Datos del patrocinador') ?></div>
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => ['id_patrocinador', 'razon_social', 'nif_cif', 'web_url'],
            ]) ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold"><?= Yii::t('app', 'Anuncios publicados') ?></div>
        <div class="card-body table-responsive">
            <?= GridView::widget([
                'dataProvider' => $anunciosProvider,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'columns' => [
                    'id_anuncio',
                    'titulo',
                    'fecha_inicio',
                    'fecha_fin',
                    [
                        'attribute' => 'visible',
                        'format' => 'raw',
                        'value' => fn($m) => (int) $m->visible === 1
                            ? '<span class="badge bg-success">' . Yii::t('app', 'Visible') . '</span>'
                            : '<span class="badge bg-secondary">' . Yii::t('app', 'Oculto') . '</span>',
                    ],
                    [
                        'label' => Yii::t('app', 'Acciones'),
                        'format' => 'raw',
                        'value' => fn($m) =>
                            Html::a(Yii::t('app', 'Probar'), ['clic', 'id_anuncio' => $m->id_anuncio], ['class' => 'btn btn-sm btn-outline-info me-1']) .
                            Html::a(Yii::t('app', 'Editar'), ['editar-anuncio', 'id_anuncio' => $m->id_anuncio], ['class' => 'btn btn-sm btn-outline-primary me-1']) .
                            Html::a(Yii::t('app', 'Eliminar'), ['eliminar-anuncio', 'id_anuncio' => $m->id_anuncio], [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data' => ['confirm' => Yii::t('app', '¿Eliminar este anuncio?'), 'method' => 'post'],
                            ]),
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>