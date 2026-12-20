<?php
// update.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar configuración: {clave}', ['clave' => $model->clave]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Configuración'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->clave, 'url' => ['view', 'id_configuracion' => $model->id_configuracion]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Editar');
?>
<div class="configuracion-update">
    <h1 class="h3 mb-4"><?= Html::encode($this->title) ?></h1>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>