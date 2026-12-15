<?php

declare(strict_types=1);

use yii\helpers\Html;

$this->title = 'Gestión de Idiomas Disponibles';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ro-admin-card">
    <div class="ro-admin-header">
        <h1 class="h4 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('+ Nuevo idioma', ['guardar'], ['class' => 'btn btn-primary btn-sm']) ?>
    </div>
    <p class="small text-body-secondary">Almacenado en la tabla existente <code>configuracion</code> (claves <code>idioma_*</code>) sin modificar el esquema de la base de datos.</p>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Código ISO</th><th>Nombre</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php if (empty($idiomas)): ?>
                <tr><td colspan="4" class="text-center text-body-secondary py-3">No hay idiomas configurados todavía. Pulsa "+ Nuevo idioma" para añadir uno (ej. es, gl, en).</td></tr>
            <?php endif; ?>
            <?php foreach ($idiomas as $i): ?>
                <tr>
                    <td><code><?= Html::encode($i['codigo']) ?></code></td>
                    <td><?= Html::encode($i['nombre']) ?></td>
                    <td><?= $i['activo'] ? '<span class="badge text-bg-success">Activo</span>' : '<span class="badge text-bg-secondary">Inactivo</span>' ?></td>
                    <td class="text-end">
                        <?= Html::a('Editar', ['guardar', 'codigo' => $i['codigo']], ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        <?= Html::a($i['activo'] ? 'Desactivar' : 'Activar', ['toggle', 'id' => $i['id']], ['class' => 'btn btn-outline-warning btn-sm', 'data-method' => 'post']) ?>
                        <?= Html::a('Eliminar', ['delete', 'id' => $i['id']], ['class' => 'btn btn-outline-danger btn-sm', 'data-method' => 'post', 'data-confirm' => '¿Eliminar este idioma?']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
