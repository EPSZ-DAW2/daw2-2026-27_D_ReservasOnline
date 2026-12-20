<?php
// about.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Acerca de');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-about card">
    <div class="card-body">
        <h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>
        <p class="mb-0"><?= Yii::t('app', 'Plataforma de gestión de establecimientos, reservas y eventos.') ?></p>
    </div>
</div>