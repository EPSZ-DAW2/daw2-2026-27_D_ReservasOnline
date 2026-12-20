<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Test JUI / Bootstrap 5');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="test-index card">
    <div class="card-body">
        <h1 class="h3 mb-3"><?= Html::encode($this->title) ?></h1>
        <p class="text-body-secondary">
            <?= Yii::t('app', 'Endpoint JSON de autocompletado:') ?>
            <code><?= Html::encode(Url::to(['/test/buscar-lenguaje', 'term' => 'p'])) ?></code>
        </p>
    </div>
</div>