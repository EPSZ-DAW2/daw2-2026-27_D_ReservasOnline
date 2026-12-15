<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Asistentes: ' . $evento->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Eventos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $evento->titulo, 'url' => ['view', 'id' => $evento->id_evento]];
$this->params['breadcrumbs'][] = 'Asistentes';
?>
<div class="ro-admin-card">
    <div class="ro-admin-header">
        <div>
            <h1 class="h4 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
            <small class="text-body-secondary">Ocupación: <?= $evento->getPlazasOcupadas() ?> / <?= (int)$evento->aforo_total ?> plazas</small>
        </div>
        <?= Html::a('&larr; Volver a eventos', ['index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Asistente</th><th>Código QR</th><th>Entradas</th><th>Fecha inscripción</th><th>Asistencia</th><th class="text-end">Acción</th></tr></thead>
            <tbody>
            <?php if (empty($asistentes)): ?>
                <tr><td colspan="6" class="text-center text-body-secondary py-3">Aún no hay inscritos en este evento.</td></tr>
            <?php endif; ?>
            <?php foreach ($asistentes as $a): ?>
                <tr>
                    <td><?= Html::encode($a->usuario ? $a->usuario->getNombreCompleto() : ('Usuario #' . $a->id_usuario)) ?></td>
                    <td><code><?= Html::encode($a->codigo_entrada_qr) ?></code></td>
                    <td><?= (int)$a->num_entradas ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($a->fecha_inscripcion)) ?></td>
                    <td><?= $a->asistencia_confirmada ? '<span class="badge text-bg-success">Confirmada</span>' : '<span class="badge text-bg-warning">Pendiente</span>' ?></td>
                    <td class="text-end">
                        <?= Html::a($a->asistencia_confirmada ? 'Marcar pendiente' : 'Confirmar entrada', ['confirmar-asistencia', 'id' => $a->id_asistente_evento], ['class' => 'btn btn-outline-primary btn-sm', 'data-method' => 'post']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
