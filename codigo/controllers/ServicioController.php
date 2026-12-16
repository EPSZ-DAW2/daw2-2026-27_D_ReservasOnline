<?php

namespace app\controllers;

use Yii;
use app\models\Servicio;
use app\models\ServicioSearch;
use app\models\Negocio;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class ServicioController extends Controller
{
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            // Solo gestores de negocio y administradores gestionan el catálogo de servicios
                            'actions' => ['index', 'view', 'create', 'update', 'delete'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esGestor() || $u->esAdministrador());
                            },
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new ServicioSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id_servicio)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_servicio),
        ]);
    }

    public function actionCreate($id_negocio = null)
    {
        $model = new Servicio();
        $usuario = Yii::$app->user->identity;

        // Precargar el negocio recibido por parámetro o el del gestor conectado
        if ($id_negocio !== null) {
            $model->id_negocio = (int) $id_negocio;
        } elseif (!$usuario->esAdministrador()) {
            $negocioPropio = Negocio::findOne(['id_usuario_gestor' => $usuario->id_usuario]);
            if ($negocioPropio !== null) {
                $model->id_negocio = $negocioPropio->id_negocio;
            }
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarNegocio($model);
            $this->normalizarFianza($model);

            if (!$model->hasErrors() && $model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Servicio creado correctamente.'));
                return $this->redirect(['view', 'id_servicio' => $model->id_servicio]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_servicio)
    {
        $model = $this->findModel($id_servicio);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarNegocio($model);
            $this->normalizarFianza($model);

            if (!$model->hasErrors() && $model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Servicio actualizado correctamente.'));
                return $this->redirect(['view', 'id_servicio' => $model->id_servicio]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_servicio)
    {
        $this->findModel($id_servicio)->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Servicio eliminado correctamente.'));

        return $this->redirect(['index']);
    }

    /**
     * Comprueba que el negocio seleccionado existe y pertenece al gestor autenticado
     */
    protected function verificarNegocio(Servicio $model)
    {
        $usuario = Yii::$app->user->identity;
        $negocio = Negocio::findOne($model->id_negocio);

        if ($negocio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El establecimiento seleccionado no existe.'));
        }
        if ($negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No puedes gestionar servicios de un negocio que no es tuyo.'));
        }
    }

    /**
     * Asegura coherencia entre requiere_fianza e importe_fianza antes de guardar
     */
    protected function normalizarFianza(Servicio $model)
    {
        if (empty($model->requiere_fianza)) {
            $model->importe_fianza = 0;
        } elseif ((float)$model->importe_fianza <= 0) {
            $model->addError('importe_fianza', Yii::t('app', 'Si el servicio requiere fianza, debes indicar un importe mayor que 0.'));
        }
    }

    protected function findModel($id_servicio)
    {
        $model = Servicio::findOne(['id_servicio' => $id_servicio]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El servicio solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = ($model->negocio !== null && $model->negocio->id_usuario_gestor === $usuario->id_usuario);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este servicio.'));
        }

        return $model;
    }
}