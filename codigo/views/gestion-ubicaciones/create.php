<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Nueva Ubicación';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Ubicaciones', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<h1 class="h3 fw-bold mb-3"><?= Html::encode($this->title) ?></h1>
<?= $this->render('_form', ['model' => $model]) ?>
