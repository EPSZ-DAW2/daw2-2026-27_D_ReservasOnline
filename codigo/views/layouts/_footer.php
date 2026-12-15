<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\helpers\Html;
?>
<footer id="footer" class="mt-auto py-4 ro-footer">
    <div class="container">
        <div class="row gy-3 align-items-center text-body-secondary small">
            <div class="col-md-5 text-center text-md-start">
                <strong>Control de Reservas OnLine</strong> &copy; <?= date('Y') ?><br>
                <span>DAW2 · Bloque 5 (D3+DS): Diseño, Estilos, Portal W5 y Gestión G5</span>
            </div>
            <div class="col-md-4 text-center">
                <?= Html::a('Buscador', ['/buscar/index'], ['class' => 'text-decoration-none me-3']) ?>
                <?= Html::a('Ubicaciones', ['/ubicaciones/index'], ['class' => 'text-decoration-none me-3']) ?>
                <?= Html::a('Eventos', ['/eventos/index'], ['class' => 'text-decoration-none']) ?>
            </div>
            <div class="col-md-3 text-center text-md-end">
                <a href="https://www.yiiframework.com/" rel="external" class="text-body-secondary text-decoration-none">
                    Yii2 + Bootstrap 5
                </a>
            </div>
        </div>
    </div>
</footer>
