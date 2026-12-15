<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Negocio;
use app\models\Usuario;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class GestionUbicacionesController extends Controller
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
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['delete' => ['POST']]],
        ];
    }

    public function actionIndex(): string
    {
        /** @var Usuario $u */
        $u = Yii::$app->user->identity;
        $query = Negocio::find()->with(['sector', 'gestor']);
        if (!$u->isAdmin()) {
            $query->andWhere(['id_usuario_gestor' => $u->id_usuario]);
        }

        $q = trim((string)Yii::$app->request->get('q', ''));
        $estado = Yii::$app->request->get('activo', '');
        if ($q !== '') $query->andWhere(['or', ['like', 'nombre', $q], ['like', 'ciudad', $q]]);
        if ($estado !== '') $query->andWhere(['activo' => (int)$estado]);

        $dataProvider = new ActiveDataProvider(['query' => $query->orderBy('nombre'), 'pagination' => ['pageSize' => 15]]);
        return $this->render('index', compact('dataProvider', 'q', 'estado'));
    }

    public function actionView(int $id): string
    {
        $model = $this->findModel($id);
        return $this->render('view', compact('model'));
    }

    public function actionCreate(): Response|string
    {
        $model = new Negocio(['id_usuario_gestor' => (int)Yii::$app->user->id, 'activo' => 1, 'margen_cancelacion' => 24]);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Ubicación creada correctamente.');
            return $this->redirect(['view', 'id' => $model->id_negocio]);
        }
        return $this->render('create', compact('model'));
    }

    public function actionUpdate(int $id): Response|string
    {
        $model = $this->findModel($id);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Ubicación actualizada.');
            return $this->redirect(['view', 'id' => $model->id_negocio]);
        }
        return $this->render('update', compact('model'));
    }

    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id);
        if ($motivo = $model->getMotivoBloqueoEliminacion()) {
            Yii::$app->session->setFlash('error', $motivo);
            return $this->redirect(['index']);
        }
        $model->delete();
        Yii::$app->session->setFlash('success', 'Ubicación eliminada correctamente.');
        return $this->redirect(['index']);
    }

    protected function findModel(int $id): Negocio
    {
        $model = Negocio::find()->with(['sector', 'gestor', 'servicios', 'horarios', 'eventos'])->where(['id_negocio' => $id])->one();
        if (!$model) {
            throw new NotFoundHttpException('Ubicación no encontrada.');
        }
        /** @var Usuario $u */
        $u = Yii::$app->user->identity;
        if (!$u->isAdmin() && (int)$model->id_usuario_gestor !== (int)$u->id_usuario) {
            throw new NotFoundHttpException('No tienes permiso para gestionar esta ubicación.');
        }
        return $model;
    }
}
