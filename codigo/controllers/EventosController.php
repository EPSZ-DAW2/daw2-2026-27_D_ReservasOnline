<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\AsistenteEvento;
use app\models\Evento;
use app\models\Negocio;
use app\models\Sector;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class EventosController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['inscribirse'],
                'rules' => [['actions' => ['inscribirse'], 'allow' => true, 'roles' => ['@']]],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $req = Yii::$app->request;
        $idNegocio = $req->get('id_negocio', '');
        $idSector = $req->get('id_sector', '');
        $fecha = trim((string)$req->get('fecha', ''));
        $perPage = $req->get('perPage', 10);

        Yii::$app->session->set('w5_ultimo_filtro_eventos', $req->url);

        $query = Evento::find()->joinWith(['negocio n'])->with(['negocio.sector'])
            ->where(['evento.activo' => 1, 'n.activo' => 1])
            ->andWhere(['>=', 'evento.fecha_fin', date('Y-m-d H:i:s')]);

        if ($idNegocio !== '') $query->andWhere(['evento.id_negocio' => (int)$idNegocio]);
        if ($idSector !== '') $query->andWhere(['n.id_sector' => (int)$idSector]);
        if ($fecha !== '') $query->andWhere(['>=', 'evento.fecha_inicio', $fecha . ' 00:00:00']);

        $pagination = ($perPage === 'all') ? false : ['pageSize' => in_array((int)$perPage, [10,25,50,75,100], true) ? (int)$perPage : 10];
        $dataProvider = new ActiveDataProvider(['query' => $query->orderBy(['evento.fecha_inicio' => SORT_ASC]), 'pagination' => $pagination]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'ubicaciones' => Negocio::find()->select(['nombre', 'id_negocio'])->where(['activo' => 1])->indexBy('id_negocio')->orderBy('nombre')->column(),
            'sectores' => Sector::getListaDesplegable(),
            'filtros' => compact('idNegocio', 'idSector', 'fecha', 'perPage'),
        ]);
    }

    public function actionVer(int $id): string
    {
        $evento = Evento::find()->with(['negocio.sector', 'anuncios'])->where(['id_evento' => $id, 'activo' => 1])->one();
        if (!$evento) {
            throw new NotFoundHttpException('Evento no encontrado.');
        }
        $volverUrl = Yii::$app->session->get('w5_ultimo_filtro_eventos', ['/eventos/index']);
        return $this->render('ver', compact('evento', 'volverUrl'));
    }

    public function actionInscribirse(int $id): Response
    {
        $evento = Evento::findOne(['id_evento' => $id, 'activo' => 1]);
        if (!$evento || !$evento->estaAbiertoInscripcion()) {
            Yii::$app->session->setFlash('error', 'Las inscripciones para este evento están cerradas o el aforo está completo.');
            return $this->redirect(['ver', 'id' => $id]);
        }

        $asistente = new AsistenteEvento([
            'id_evento' => $evento->id_evento,
            'id_usuario' => (int)Yii::$app->user->id,
            'num_entradas' => max(1, (int)Yii::$app->request->post('num_entradas', 1)),
        ]);

        if ($asistente->save()) {
            Yii::$app->session->setFlash('success', "Inscripción confirmada. Código QR: {$asistente->codigo_entrada_qr}");
        } else {
            Yii::$app->session->setFlash('error', implode(' ', $asistente->getFirstErrors()));
        }
        return $this->redirect(['ver', 'id' => $id]);
    }
}
