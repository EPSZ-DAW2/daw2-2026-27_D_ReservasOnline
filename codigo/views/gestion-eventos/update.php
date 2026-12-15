<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Editar Evento: ' . $model->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Eventos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->titulo, 'url' => ['view', 'id' => $model->id_evento]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<h1 class="h3 fw-bold mb-3"><?= Html::encode($this->title) ?></h1>
<?= $this->render('_form', ['model' => $model]) ?>
