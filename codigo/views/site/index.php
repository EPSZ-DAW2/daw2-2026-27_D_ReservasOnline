<?php
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Sector[] $sectores */
/** @var app\models\Negocio[] $negociosDestacados */
/** @var app\models\Evento[] $proximosEventos */

$this->title = Yii::$app->name;
?>
<div class="site-index">
    <div class="bg-primary hero-banner text-white p-5 mb-4">
        <h1 class="display-6 fw-bold mb-2"><?= Html::encode($this->title) ?></h1>
        <p class="lead mb-4"><?= Yii::t('app', 'Encuentra establecimientos, reserva servicios e inscríbete en los próximos eventos.') ?></p>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a(Yii::t('app', 'Explorar negocios'), ['/negocio/index'], ['class' => 'btn btn-dark']) ?>
            <?= Html::a(Yii::t('app', 'Ver eventos'), ['/evento/index'], ['class' => 'btn btn-outline-light']) ?>
        </div>
    </div>

    <h2 class="h4 mb-3"><?= Yii::t('app', 'Sectores') ?></h2>
    <div class="d-flex flex-wrap gap-2 mb-4">
        <?php foreach ($sectores as $sector): ?>
            <?= Html::a(Html::encode($sector->nombre), ['/negocio/index', 'NegocioSearch' => ['id_sector' => $sector->id_sector]], ['class' => 'bubble-badge text-decoration-none']) ?>
        <?php endforeach; ?>
    </div>

    <h2 class="h4 mb-3"><?= Yii::t('app', 'Negocios destacados') ?></h2>
    <div class="row g-3 mb-4">
        <?php foreach ($negociosDestacados as $negocio): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <span class="badge bg-info align-self-start mb-2"><?= Html::encode($negocio->sector->nombre ?? '') ?></span>
                        <h3 class="h5 card-title"><?= Html::encode($negocio->nombre) ?></h3>
                        <p class="card-text text-body-secondary small"><?= Html::encode($negocio->ciudad ?? '') ?></p>
                        <?= Html::a(Yii::t('app', 'Ver ficha'), ['/negocio/view', 'id_negocio' => $negocio->id_negocio], ['class' => 'btn btn-outline-primary btn-sm mt-auto']) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="h4 mb-3"><?= Yii::t('app', 'Próximos eventos') ?></h2>
    <div class="row g-3">
        <?php foreach ($proximosEventos as $evento): ?>
            <div class="col-12 col-md-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <span class="bubble-badge align-self-start mb-2"><?= Html::encode($evento->fecha_inicio) ?></span>
                        <h3 class="h5 card-title"><?= Html::encode($evento->titulo) ?></h3>
                        <p class="card-text text-body-secondary small"><?= Html::encode($evento->negocio->nombre ?? '') ?></p>
                        <?= Html::a(Yii::t('app', 'Ver evento'), ['/evento/view', 'id_evento' => $evento->id_evento], ['class' => 'btn btn-outline-primary btn-sm mt-auto']) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>