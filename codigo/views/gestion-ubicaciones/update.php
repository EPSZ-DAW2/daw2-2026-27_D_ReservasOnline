<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Editar Ubicación: ' . $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Ubicaciones', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nombre, 'url' => ['view', 'id' => $model->id_negocio]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<h1 class="h3 fw-bold mb-3"><?= Html::encode($this->title) ?></h1>
<?= $this->render('_form', ['model' => $model]) ?>
