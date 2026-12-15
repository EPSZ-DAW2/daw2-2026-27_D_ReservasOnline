<?php

declare(strict_types=1);

use yii\bootstrap5\LinkPager;
use yii\helpers\Html;

$opciones = [
    '10' => '10 por página',
    '25' => '25 por página',
    '50' => '50 por página',
    '75' => '75 por página',
    '100' => '100 por página',
    'all' => 'Todos',
];
$actual = (string)($perPage ?? 10);
$total = $dataProvider->getTotalCount();
?>
<div class="ro-pagination-bar">
    <div class="small text-body-secondary">
        Mostrando <strong><?= count($dataProvider->getModels()) ?></strong> de <strong><?= $total ?></strong> resultados
    </div>
    <div class="d-flex align-items-center gap-2">
        <label for="ro-per-page" class="small text-body-secondary mb-0">Mostrar:</label>
        <?= Html::dropDownList('perPage', $actual, $opciones, [
            'id' => 'ro-per-page',
            'class' => 'form-select form-select-sm',
            'style' => 'width:auto',
            'data-ro-per-page' => '1',
        ]) ?>
    </div>
    <?php if ($dataProvider->getPagination() !== false && $dataProvider->getPagination()->getPageCount() > 1): ?>
        <div>
            <?= LinkPager::widget([
                'pagination' => $dataProvider->getPagination(),
                'options' => ['class' => 'pagination pagination-sm mb-0'],
            ]) ?>
        </div>
    <?php endif; ?>
</div>
