<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use app\models\Usuario;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;

/** @var Usuario|null $usuario */
$usuario = Yii::$app->user->isGuest ? null : Yii::$app->user->identity;
$puedeGestionar = $usuario instanceof Usuario && $usuario->puedeGestionarG5();
$esAdmin = $usuario instanceof Usuario && $usuario->isAdmin();

$items = [
    ['label' => 'Inicio', 'url' => ['/site/index']],
    ['label' => 'Buscador', 'url' => ['/buscar/index']],
    ['label' => 'Ubicaciones', 'url' => ['/ubicaciones/index']],
    ['label' => 'Eventos', 'url' => ['/eventos/index']],
];

if ($puedeGestionar) {
    $g5Items = [
        ['label' => 'Ubicaciones / Proveedores', 'url' => ['/gestion-ubicaciones/index']],
        ['label' => 'Eventos y Aforo', 'url' => ['/gestion-eventos/index']],
    ];
    if ($esAdmin) {
        $g5Items[] = ['label' => 'Idiomas disponibles', 'url' => ['/gestion-idiomas/index']];
    }
    $items[] = [
        'label' => 'Gestión (G5)',
        'items' => $g5Items,
    ];
}

$rightItems = [];
if (Yii::$app->user->isGuest) {
    $rightItems[] = ['label' => 'Iniciar sesión', 'url' => ['/site/login']];
} else {
    $nombreUsuario = $usuario instanceof Usuario ? $usuario->getNombreCompleto() : 'Usuario';
    $rolUsuario = $usuario instanceof Usuario ? strtoupper((string)$usuario->rol) : '';
    $rightItems[] = [
        'label' => Html::encode($nombreUsuario) . ' <span class="badge bg-info text-dark ms-1">' . Html::encode($rolUsuario) . '</span>',
        'items' => [
            [
                'label' => 'Cerrar sesión',
                'url' => ['/site/logout'],
                'linkOptions' => ['data-method' => 'post'],
            ],
        ],
    ];
}
?>
<header id="header">
    <?php NavBar::begin([
        'brandLabel' => '<span>&#128197;</span> <span>Reservas OnLine</span>',
        'brandUrl' => Yii::$app->homeUrl,
        'options' => ['class' => 'navbar navbar-expand-lg navbar-dark ro-navbar fixed-top'],
    ]) ?>

    <?= Nav::widget([
        'options' => ['class' => 'navbar-nav me-auto mb-2 mb-lg-0 gap-1'],
        'encodeLabels' => false,
        'items' => $items,
    ]) ?>

    <?= Nav::widget([
        'options' => ['class' => 'navbar-nav ms-auto align-items-lg-center gap-1'],
        'encodeLabels' => false,
        'items' => $rightItems,
    ]) ?>

    <?= Html::button('&#127769;', [
        'id' => 'theme-toggle',
        'class' => 'btn btn-outline-light btn-sm ms-lg-2',
        'aria-label' => 'Cambiar tema claro/oscuro',
        'title' => 'Cambiar tema claro/oscuro',
    ]) ?>

    <?php NavBar::end() ?>
</header>
