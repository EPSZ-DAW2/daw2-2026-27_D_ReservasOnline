<?php

use yii\helpers\Html;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use app\assets\AppAsset;

AppAsset::register($this);

$usuario = Yii::$app->user->identity;
$esAdmin = $usuario !== null && $usuario->esAdministrador();
$esGestor = $usuario !== null && $usuario->esGestor();
$esPatrocinador = $usuario !== null && $usuario->esPatrocinador();
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<header id="header">
    <?php
    NavBar::begin([
        'brandLabel' => Html::encode(Yii::$app->name),
        'brandUrl' => Yii::$app->homeUrl,
        'options' => ['class' => 'navbar navbar-expand-md fixed-top'],
    ]);

    $items = [
        ['label' => 'Establecimientos', 'url' => ['/negocio/index']],
        ['label' => 'Eventos', 'url' => ['/evento/index']],
        ['label' => 'Valoraciones', 'url' => ['/comentario/index']],
    ];

    if (!Yii::$app->user->isGuest) {
        $items[] = ['label' => 'Reservas', 'url' => ['/reserva/index']];
        $items[] = ['label' => 'Pagos', 'url' => ['/pago/index']];
        $items[] = ['label' => 'Bandeja', 'url' => ['/incidencia/index']];

        if ($esGestor || $esAdmin) {
            $items[] = [
                'label' => 'Gestión',
                'items' => [
                    ['label' => 'Servicios', 'url' => ['/servicio/index']],
                    ['label' => 'Recursos', 'url' => ['/recurso/index']],
                    ['label' => 'Horarios', 'url' => ['/horario/index']],
                    ['label' => 'Validar QR', 'url' => ['/evento/validar-qr']],
                ],
            ];
        }

        if ($esPatrocinador || $esAdmin) {
            $items[] = ['label' => 'Patrocinadores', 'url' => ['/patrocinador/index']];
        }

        if ($esAdmin) {
            $items[] = ['label' => 'Usuarios', 'url' => ['/usuario/index']];
        }

        $items[] = [
            'label' => 'Mi perfil',
            'items' => [
                ['label' => 'Ver perfil', 'url' => ['/usuario/perfil']],
                ['label' => 'Acerca de', 'url' => ['/site/about']],
                ['label' => 'Contacto', 'url' => ['/site/contact']],
                '<li class="dropdown-divider"></li>',
                '<li>'
                    . Html::beginForm(['/site/logout'], 'post', ['class' => 'px-3 py-1'])
                    . Html::submitButton('Salir', ['class' => 'btn btn-link nav-link text-start p-0 w-100'])
                    . Html::endForm()
                    . '</li>',
            ],
        ];
    } else {
        $items[] = ['label' => 'Acerca de', 'url' => ['/site/about']];
        $items[] = ['label' => 'Contacto', 'url' => ['/site/contact']];
        $items[] = ['label' => 'Registro', 'url' => ['/usuario/registro']];
        $items[] = ['label' => 'Entrar', 'url' => ['/site/login']];
    }

    echo Nav::widget([
        'options' => ['class' => 'navbar-nav ms-auto mb-2 mb-md-0'],
        'items' => $items,
    ]);

    NavBar::end();
    ?>
</header>

<main>
    <div class="container">
        <?= $content ?>
    </div>
</main>

<footer id="footer" class="py-3 mt-auto">
    <div class="container d-flex justify-content-between align-items-center">
        <span class="text-secondary small"><?= Html::encode(Yii::$app->name) ?></span>
        <button type="button" id="theme-toggle" class="btn btn-sm btn-outline-secondary">Tema</button>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
