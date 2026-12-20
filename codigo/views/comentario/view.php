<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Comentario $model */

$this->title = Yii::t('app', 'Comentario #{id}', ['id' => $model->id_comentario]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Comentarios'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$esGuest = Yii::$app->user->isGuest;
$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();
$esAutor = $usuario && (int) $model->id_usuario === (int) $usuario->id_usuario;
$esGestorPropio = $usuario && $model->negocio && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;
?>
<div class="comentario-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($esAdmin || $esGestorPropio): ?>
                <?= Html::a(Yii::t('app', 'Responder'), ['responder', 'id_comentario' => $model->id_comentario], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>
            <?php if (!$esGuest && !$esAutor): ?>
                <?= Html::a(Yii::t('app', 'Denunciar'), ['denunciar', 'id_comentario' => $model->id_comentario], [
                    'class' => 'btn btn-outline-warning',
                    'data' => [
                        'confirm' => Yii::t('app', '¿Deseas denunciar este comentario para su revisión?'),
                        'method' => 'post',
                    ],
                ]) ?>
            <?php endif; ?>
            <?php if ($esAdmin): ?>
                <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_comentario' => $model->id_comentario], ['class' => 'btn btn-outline-secondary']) ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_comentario' => $model->id_comentario], [
                    'class' => 'btn btn-danger',
                    'data' => [
                        'confirm' => Yii::t('app', '¿Seguro que deseas eliminar este comentario?'),
                        'method' => 'post',
                    ],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">
            <?= Html::encode($model->negocio->nombre ?? Yii::t('app', 'Establecimiento')) ?>
        </div>
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => [
                    'id_comentario',
                    'id_negocio',
                    'id_reserva',
                    'puntuacion',
                    'texto:ntext',
                    'fecha_creacion',
                    [
                        'attribute' => 'num_denuncias',
                        'visible' => $esAdmin,
                    ],
                    [
                        'attribute' => 'bloqueado',
                        'visible' => $esAdmin || $esAutor,
                        'format' => 'raw',
                        'value' => (int) $model->bloqueado === 1
                            ? '<span class="badge bg-danger">' . Yii::t('app', 'Bloqueado') . '</span>'
                            : '<span class="badge bg-success">' . Yii::t('app', 'Visible') . '</span>',
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>