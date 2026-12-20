<?php
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Configuracion $model */

$this->title = $model->clave ?? ('#' . $model->id_configuracion);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Configuración'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="configuracion-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><code><?= Html::encode($this->title) ?></code></h1>
        <?= Html::a(Yii::t('app', 'Editar'), ['update', 'id_configuracion' => $model->id_configuracion], ['class' => 'btn btn-primary']) ?>
    </div>

    <div class="card">
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless mb-0'],
                'attributes' => [
                    'id_configuracion',
                    'clave',
                    'valor:ntext',
                ],
            ]) ?>
        </div>
    </div>
</div>