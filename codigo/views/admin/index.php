<?php
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
$this->title = Yii::t('app', 'Panel de Administración');
$this->params['breadcrumbs'][] = $this->title;

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario && $usuario->esAdministrador();

$secciones = [
    ['titulo' => 'Negocios', 'desc' => 'Supervisa y gestiona establecimientos.', 'ruta' => ['/negocio/index'], 'badge' => 'Catálogo'],
    ['titulo' => 'Eventos', 'desc' => 'Control de eventos, aforos y denuncias.', 'ruta' => ['/evento/index'], 'badge' => 'Agenda'],
    ['titulo' => 'Comentarios', 'desc' => 'Moderación de valoraciones y respuestas.', 'ruta' => ['/comentario/index'], 'badge' => 'Moderación'],
    ['titulo' => 'Incidencias', 'desc' => 'Bandeja de consultas, denuncias y bloqueos.', 'ruta' => ['/incidencia/index'], 'badge' => 'Soporte'],
    ['titulo' => 'Configuración', 'desc' => 'Parámetros globales del sistema.', 'ruta' => ['/configuracion/index'], 'badge' => 'Sistema'],
    ['titulo' => 'Etiquetas', 'desc' => 'Gestión y revisión de etiquetas.', 'ruta' => ['/etiqueta/index'], 'badge' => 'Catálogo'],
    ['titulo' => 'Logs', 'desc' => 'Auditoría y registro de eventos del sistema.', 'ruta' => ['/log/index'], 'badge' => 'Auditoría'],
    ['titulo' => 'Horarios', 'desc' => 'Horarios semanales y excepciones.', 'ruta' => ['/horario-semanal/index'], 'badge' => 'Agenda'],
];
?>
<?php if (!$esAdmin): ?>
    <div class="alert alert-warning">
        <?= Yii::t('app', 'No es posible acceder al panel de administración: esta vista está restringida a administradores.') ?>
    </div>
<?php else: ?>
<div class="admin-index">
    <div class="bubble-glass p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="bubble-badge mb-2"><?= Yii::t('app', 'Administración') ?></span>
            <h1 class="h3 mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Acceso rápido a los módulos de gestión y moderación de la plataforma.') ?></p>
        </div>
    </div>

    <div class="row g-3">
        <?php foreach ($secciones as $sec): ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="<?= Url::to($sec['ruta']) ?>" class="text-decoration-none">
                    <div class="card h-100 extension-card">
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-info align-self-start mb-2"><?= Html::encode($sec['badge']) ?></span>
                            <h2 class="h5 card-title mb-2"><?= Html::encode($sec['titulo']) ?></h2>
                            <p class="card-text text-body-secondary small mb-0"><?= Html::encode($sec['desc']) ?></p>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>