<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = $model->username ?? ('Usuario #' . $model->id_usuario);
$this->params['breadcrumbs'][] = $this->title;

$usuarioActual = Yii::$app->user->identity;
$esAdmin = $usuarioActual && $usuarioActual->esAdministrador();
?>
<div class="usuario-view">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a(Yii::t('app', 'Editar perfil'), ['update', 'id_usuario' => $model->id_usuario], ['class' => 'btn btn-primary']) ?>
            <?php if ($esAdmin && (int) $model->id_usuario !== (int) $usuarioActual->id_usuario): ?>
                <?= Html::a(Yii::t('app', 'Eliminar'), ['delete', 'id_usuario' => $model->id_usuario], [
                    'class' => 'btn btn-danger',
                    'data' => ['confirm' => Yii::t('app', '¿Eliminar este usuario?'), 'method' => 'post'],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => ['id_usuario', 'username', 'email:email', 'rol'],
            ]) ?>
        </div>
    </div>
</div>