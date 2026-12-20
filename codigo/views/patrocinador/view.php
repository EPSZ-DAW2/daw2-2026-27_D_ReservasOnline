<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\Patrocinador $model */
/** @var yii\data\ActiveDataProvider $anunciosProvider */

$esAdmin = Yii::$app->user->identity !== null && Yii::$app->user->identity->esAdministrador();

$this->title = $model->nombre_comercial ?? $model->razon_social ?? Yii::t('app', 'Perfil de patrocinador');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Patrocinadores'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="patrocinador-view">
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0"><?= Html::encode($this->title) ?></h1>
                <?php if (!empty($model->razon_social) && $model->razon_social !== $this->title): ?>
                    <small class="text-secondary"><?= Html::encode($model->razon_social) ?></small>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($esAdmin): ?>
                    <?= Html::a(Yii::t('app', 'Listado'), ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?php endif; ?>
                <?= Html::a(
                    Yii::t('app', 'Nuevo anuncio'),
                    ['crear-anuncio', 'id_patrocinador' => $model->id_patrocinador],
                    ['class' => 'btn btn-primary btn-sm']
                ) ?>
                <?= Html::a(Yii::t('app', 'Editar perfil'), ['update', 'id_patrocinador' => $model->id_patrocinador], ['class' => 'btn btn-warning btn-sm']) ?>
                <?php if ($esAdmin): ?>
                    <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_patrocinador' => $model->id_patrocinador], [
                        'class' => 'btn btn-danger btn-sm',
                        'data' => [
                            'method' => 'post',
                            'confirm' => Yii::t('app', '¿Eliminar este perfil de patrocinador?'),
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-bordered mb-4'],
                'attributes' => [
                    'nombre_comercial',
                    'razon_social',
                    'nif_cif',
                    'telefono_contacto',
                    'email_contacto:email',
                    'web_url:url',
                ],
            ]) ?>

            <h2 class="h5 mb-3"><?= Yii::t('app', 'Anuncios publicados') ?></h2>
            <?= GridView::widget([
                'dataProvider' => $anunciosProvider,
                'tableOptions' => ['class' => 'table table-hover mb-0'],
                'columns' => [
                    'titulo',
                    [
                        'label' => Yii::t('app', 'Destino'),
                        'value' => static function ($anuncio) {
                            if ($anuncio->evento !== null) {
                                return $anuncio->evento->titulo;
                            }
                            if ($anuncio->negocio !== null) {
                                return $anuncio->negocio->nombre;
                            }
                            if ($anuncio->sector !== null) {
                                return $anuncio->sector->nombre;
                            }
                            return Yii::t('app', 'Sitio web');
                        },
                    ],
                    [
                        'attribute' => 'fecha_inicio',
                        'format' => ['date', 'short'],
                    ],
                    [
                        'attribute' => 'fecha_fin',
                        'format' => ['date', 'short'],
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{ver} {editar} {eliminar}',
                        'buttons' => [
                            'ver' => static function ($url, $anuncio) {
                                return Html::a(Yii::t('app', 'Ver'), ['clic', 'id_anuncio' => $anuncio->id_anuncio], [
                                    'class' => 'btn btn-outline-primary btn-sm',
                                ]);
                            },
                            'editar' => static function ($url, $anuncio) {
                                return Html::a(Yii::t('app', 'Editar'), ['editar-anuncio', 'id_anuncio' => $anuncio->id_anuncio], [
                                    'class' => 'btn btn-outline-secondary btn-sm',
                                ]);
                            },
                            'eliminar' => static function ($url, $anuncio) {
                                return Html::a(Yii::t('app', 'Eliminar'), ['eliminar-anuncio', 'id_anuncio' => $anuncio->id_anuncio], [
                                    'class' => 'btn btn-outline-danger btn-sm',
                                    'data' => [
                                        'method' => 'post',
                                        'confirm' => Yii::t('app', '¿Eliminar este anuncio?'),
                                    ],
                                ]);
                            },
                        ],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>