<?php
// justificante.php (layout = false, listo para imprimir)
use yii\helpers\Html;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= Html::encode('Justificante ' . $model->codigo_localizador) ?></title>
    <style>
        body { font-family: system-ui, sans-serif; color: #1e293b; background: #f8fafc; padding: 2rem; }
        .box { max-width: 680px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 2rem; }
        h1 { color: #0369a1; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 0.6rem; text-align: left; }
    </style>
</head>
<body>
<div class="box">
    <h1>Justificante de Reserva</h1>
    <p><strong>Localizador:</strong> <?= Html::encode($model->codigo_localizador) ?></p>
    <p><strong>Establecimiento:</strong> <?= Html::encode($model->negocio->nombre ?? '') ?></p>
    <p><strong>Inicio:</strong> <?= Html::encode($model->fecha_hora_inicio) ?> | <strong>Fin:</strong> <?= Html::encode($model->fecha_hora_fin) ?></p>
    <p><strong>Plazas:</strong> <?= (int) $model->num_plazas ?></p>
    <?php if (!empty($pagos)): ?>
        <h3>Pagos registrados</h3>
        <table>
            <thead><tr><th>Referencia</th><th>Método</th><th>Importe</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($pagos as $p): ?>
                <tr>
                    <td><?= Html::encode($p->referencia_pasarela) ?></td>
                    <td><?= Html::encode($p->metodo_pago) ?></td>
                    <td><?= number_format((float) $p->importe, 2) ?> <?= Html::encode($p->moneda) ?></td>
                    <td><?= Html::encode($p->estado_pago) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>