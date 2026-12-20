<?php
// editar-anuncio.php
use yii\helpers\Html;

$this->title = Yii::t('app', 'Editar anuncio');
?>
<?= $this->render('crear-anuncio', ['model' => $model, 'patrocinador' => $patrocinador]) ?>