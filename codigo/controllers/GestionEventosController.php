<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\AsistenteEvento;
use app\models\Evento;
use app\models\Negocio;
use app\models\Usuario;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class GestionEventosController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [[
                    'allow' => true,
                    'roles' => ['@'],
                    'matchCallback' => fn() => Yii::$app->user->identity instanceof Usuario && Yii::$app->user->identity->puedeGestionarG5(),
                ]],
            ],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['delete' => ['POST'], 'cerrar-inscripciones' => ['POST'], 'confirmar-asistencia' => ['POST']]],
        ];
    }

    public function actionIndex(): string
    {
        /** @var Usuario $u */
        $u = Yii::$app->user->identity;
        $query = Evento::find()->joinWith(['negocio n'])->with(['negocio']);
        if (!$u->isAdmin()) {
            $query->andWhere(['n.id_usuario_gestor' => $u->id_usuario]);
        }

        $q = trim((string)Yii::$app->request->get('q', ''));
        $idNegocio = Yii::$app->request->get('id_negocio', '');
        $estado = Yii::$app->request->get('activo', '');
        if ($q !== '') $query->andWhere(['like', 'evento.titulo', $q]);
        if ($idNegocio !== '') $query->andWhere(['evento.id_negocio' => (int)$idNegocio]);
        if ($estado !== '') $query->andWhere(['evento.activo' => (int)$estado]);

        $dataProvider = new ActiveDataProvider(['query' => $query->orderBy(['evento.fecha_inicio' => SORT_DESC]), 'pagination' => ['pageSize' => 15]]);
        $ubicaciones = Negocio::getListaDesplegable($u->isAdmin() ? null : (int)$u->id_usuario);
        return $this->render('index', compact('dataProvider', 'q', 'idNegocio', 'estado', 'ubicaciones'));
    }

    public function actionView(int $id): string
    {
        $model = $this->findModel($id);
        return $this->render('view', compact('model'));
    }

    public function actionCreate(): Response|string
    {
        $model = new Evento(['activo' => 1, 'aforo_total' => 20, 'precio_entrada' => 0]);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Evento creado correctamente.');
            return $this->redirect(['view', 'id' => $model->id_evento]);
        }
        return $this->render('create', compact('model'));
    }

    public function actionUpdate(int $id): Response|string
    {
        $model = $this->findModel($id);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Evento actualizado.');
            return $this->redirect(['view', 'id' => $model->id_evento]);
        }
        return $this->render('update', compact('model'));
    }

    public function actionCerrarInscripciones(int $id): Response
    {
        $model = $this->findModel($id);
        $model->activo = $model->activo ? 0 : 1;
        $model->save(false, ['activo']);
        Yii::$app->session->setFlash('info', $model->activo ? 'Evento reactivado / inscripciones abiertas.' : 'Evento cerrado / pausado.');
        return $this->redirect(['index']);
    }

    public function actionAsistentes(int $id): string
    {
        $evento = $this->findModel($id);
        $asistentes = AsistenteEvento::find()->with('usuario')->where(['id_evento' => $id])->orderBy(['fecha_inscripcion' => SORT_DESC])->all();
        return $this->render('asistentes', compact('evento', 'asistentes'));
    }

    public function actionConfirmarAsistencia(int $id): Response
    {
        $asistente = AsistenteEvento::findOne($id);
        if (!$asistente) {
            throw new NotFoundHttpException('Inscripción no encontrada.');
        }
        $this->findModel((int)$asistente->id_evento);
        $asistente->asistencia_confirmada = $asistente->asistencia_confirmada ? 0 : 1;
        $asistente->save(false, ['asistencia_confirmada']);
        return $this->redirect(['asistentes', 'id' => $asistente->id_evento]);
    }

    protected function findModel(int $id): Evento
    {
        $model = Evento::find()->with(['negocio', 'anuncios'])->where(['id_evento' => $id])->one();
        if (!$model) {
            throw new NotFoundHttpException('Evento no encontrado.');
        }
        /** @var Usuario $u */
        $u = Yii::$app->user->identity;
        if (!$u->isAdmin() && $model->negocio && (int)$model->negocio->id_usuario_gestor !== (int)$u->id_usuario) {
            throw new NotFoundHttpException('No tienes permiso para gestionar este evento.');
        }
        return $model;
    }
}
