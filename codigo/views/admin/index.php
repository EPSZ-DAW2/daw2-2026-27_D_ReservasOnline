<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = 'Administración';
$this->params['breadcrumbs'][] = $this->title;

// El menú global está en views/layouts/_header.php; aquí van las tarjetas del panel del administrador.
// El problema ahora mismo es q si entras en alguna no hay opcion de volver, por tanto hay que dar sea opcion desde el menú global o con algún botón.
$secciones = [
    [
        'titulo' => 'Sectores',
        'descripcion' => 'Gestiona los sectores y sus subsecciones.',
        'ruta' => ['/sector/index'],
    ],
    [
        'titulo' => 'Etiquetas',
        'descripcion' => 'Gestiona las etiquetas disponibles para los negocios.',
        'ruta' => ['/etiqueta/index'],
    ],
    [
        'titulo' => 'Configuración',
        'descripcion' => 'Consulta y modifica los parámetros de la aplicación.',
        'ruta' => ['/configuracion/index'],
    ],
    [
        'titulo' => 'Logs',
        'descripcion' => 'Consulta los registros de actividad de la aplicación.',
        'ruta' => ['/log/index'],
    ],
];
?>
<div>
    <h1><?= Html::encode($this->title) ?></h1>

    <div class="row g-3">
        <?php
        // Cada entrada de $secciones se muestra como una tarjeta con un enlace a su módulo.
        // Use clases Bootstrap para dar un estilo mientras no hay css, hay que darles nombres de clase y estilos propios en el css.
        foreach ($secciones as $seccion):
        ?>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 card-title"><?= Html::encode($seccion['titulo']) ?></h2>
                        <p class="card-text"><?= Html::encode($seccion['descripcion']) ?></p>
                        <?= Html::a('Abrir', $seccion['ruta'], ['class' => 'btn btn-primary mt-auto']) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
