<?php
use app\models\Sector;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\widgets\ActiveForm;
use yii\widgets\ListView;

/** @var yii\web\View $this */
/** @var app\models\NegocioSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Negocios y establecimientos');
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esGestorOAdmin = $usuario && ($usuario->esGestor() || $usuario->esAdministrador());

$sectores = ArrayHelper::map(
    Sector::find()->orderBy(['nombre' => SORT_ASC])->all(),
    'id_sector',
    'nombre'
);
?>
<div class="negocio-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Explora establecimientos y descubre sus servicios y eventos.') ?></p>
        </div>
        <?php if ($esGestorOAdmin): ?>
            <?= Html::a(Yii::t('app', 'Nuevo establecimiento'), ['create'], ['class' => 'btn btn-primary']) ?>
        <?php endif; ?>
    </div>

    <!-- Barra de búsqueda -->
    <div class="card mb-4">
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'options' => ['class' => 'row g-2 align-items-end'],
            ]); ?>

                <div class="col-12 col-md-5">
                    <?= $form->field($searchModel, 'nombre', ['options' => ['class' => 'mb-0']])
                        ->textInput([
                            'placeholder' => Yii::t('app', 'Buscar por nombre...'),
                        ])
                        ->label(Yii::t('app', 'Nombre')) ?>
                </div>

                <div class="col-12 col-md-3">
                    <?= $form->field($searchModel, 'ciudad', ['options' => ['class' => 'mb-0']])
                        ->textInput([
                            'placeholder' => Yii::t('app', 'Ej: Zamora, Madrid...'),
                        ])
                        ->label(Yii::t('app', 'Ciudad')) ?>
                </div>

                <div class="col-12 col-md-2">
                    <?= $form->field($searchModel, 'id_sector', ['options' => ['class' => 'mb-0']])
                        ->dropDownList($sectores, [
                            'prompt' => Yii::t('app', 'Todos'),
                        ])
                        ->label(Yii::t('app', 'Sector')) ?>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <?= Html::submitButton(Yii::t('app', 'Buscar'), ['class' => 'btn btn-primary flex-grow-1']) ?>
                    <?= Html::a(Yii::t('app', 'Limpiar'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <!-- Listado de negocios -->
    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'options' => ['class' => 'list-view row g-3'],
        'itemOptions' => ['class' => 'col-12 col-md-6 col-lg-4'],
        'emptyText' => '<div class="col-12"><div class="alert alert-light border text-center mb-0">' .
            Yii::t('app', 'No se encontraron establecimientos que coincidan con tu búsqueda.') .
            '</div></div>',
        'emptyTextOptions' => ['class' => 'col-12'],
        'layout' => "{items}\n<div class='col-12 mt-4'>{pager}</div>",
        'itemView' => static function ($model) {
            $estado = $model->isActivo()
                ? '<span class="badge bg-success">' . Yii::t('app', 'Activo') . '</span>'
                : '<span class="badge bg-secondary">' . Yii::t('app', 'Inactivo') . '</span>';

            return Html::tag('div',
                Html::tag('div',
                    Html::tag('div',
                        Html::tag('span', Html::encode($model->ciudad ?? ''), ['class' => 'bubble-badge']) . $estado,
                        ['class' => 'd-flex justify-content-between align-items-center mb-2']
                    ) .
                    Html::tag('h2', Html::encode($model->nombre), ['class' => 'h5 card-title mb-2']) .
                    Html::tag('p', Html::encode(StringHelper::truncate((string) $model->descripcion, 110)), ['class' => 'card-text text-body-secondary small']) .
                    Html::a(Yii::t('app', 'Ver ficha'), ['view', 'id_negocio' => $model->id_negocio], ['class' => 'btn btn-outline-primary btn-sm mt-auto']),
                    ['class' => 'card-body d-flex flex-column']
                ),
                ['class' => 'card h-100']
            );
        },
    ]) ?>
</div>