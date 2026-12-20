<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use app\models\Usuario;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;

/** @var Usuario|null $usuario */
$usuario = Yii::$app->user->isGuest ? null : Yii::$app->user->identity;
$esGestorOAdmin = $usuario && in_array($usuario->rol, [Usuario::ROL_GESTOR, Usuario::ROL_ADMIN], true);
$esAdminOPatrocinador = $usuario && in_array($usuario->rol, [Usuario::ROL_ADMIN, Usuario::ROL_PATROCINADOR], true);

$items = [
    ['label' => 'Inicio', 'url' => ['/site/index']],
    ['label' => 'Negocios', 'url' => ['/negocio/index']],
    ['label' => 'Eventos', 'url' => ['/evento/index']],
    [
        'label' => 'Mis Reservas',
        'url' => ['/reserva/index'],
        'visible' => !Yii::$app->user->isGuest,
    ],
    [
        'label' => 'Patrocinadores',
        'url' => ['/patrocinador/index'],
        'visible' => $esAdminOPatrocinador,
    ],
    [
        'label' => 'Gestión',
        'visible' => $esGestorOAdmin,
        'items' => [
            ['label' => 'Servicios', 'url' => ['/servicio/index']],
            ['label' => 'Recursos / Espacios', 'url' => ['/recurso/index']],
            ['label' => 'Horarios Semanales', 'url' => ['/horario-semanal/index']],
            ['label' => 'Pagos', 'url' => ['/pago/index']],
            ['label' => 'Incidencias', 'url' => ['/incidencia/index']],
            ['label' => 'Comentarios', 'url' => ['/comentario/index']],
            '<div class="dropdown-divider"></div>',
            [
                'label' => 'Usuarios',
                'url' => ['/usuario/index'],
                'visible' => $usuario && $usuario->rol === Usuario::ROL_ADMIN,
            ],
        ],
    ],
];

$rightItems = [
    [
        'label' => 'Iniciar sesión',
        'url' => ['/site/login'],
        'visible' => Yii::$app->user->isGuest,
    ],
    [
        'label' => 'Salir (' . Html::encode($usuario ? $usuario->getNombreCompleto() : '') . ')',
        'url' => ['/site/logout'],
        'linkOptions' => [
            'data-method' => 'post',
            'class' => 'nav-link logout',
        ],
        'visible' => !Yii::$app->user->isGuest,
    ],
];
?>
<header id="header">
    <?php NavBar::begin([
        'brandLabel' => 'Reservas OnLine',
        'brandUrl' => Yii::$app->homeUrl,
        'options' => ['class' => 'navbar-expand-md navbar-dark bg-dark fixed-top'],
    ]) ?>

    <?= Nav::widget([
        'options' => ['class' => 'navbar-nav me-auto'],
        'encodeLabels' => false,
        'items' => $items,
    ]) ?>

    <?= Nav::widget([
        'options' => ['class' => 'navbar-nav ms-auto'],
        'items' => $rightItems,
    ]) ?>

    <?= Html::button('&#127769;', [
        'id' => 'theme-toggle',
        'class' => 'btn btn-link nav-link fs-5',
        'aria-label' => 'Cambiar tema claro/oscuro',
    ]) ?>

    <?php NavBar::end() ?>
</header>
