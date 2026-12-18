<?php

namespace app\controllers;

use Yii;
use app\models\Servicio;
use app\models\ServicioSearch;
use app\models\Negocio;
use yii\db\IntegrityException;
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
                            'actions' => ['index', 'view', 'create', 'update', 'delete'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function () {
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

    public function actionView(int $id_servicio)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_servicio),
        ]);
    }

    public function actionCreate(?int $id_negocio = null)
    {
        $model = new Servicio();
        $model->loadDefaultValues();
        $usuario = Yii::$app->user->identity;

        if ($id_negocio !== null) {
            $negocioParam = Negocio::findOne($id_negocio);
            if ($negocioParam === null) {
                throw new NotFoundHttpException(Yii::t('app', 'El establecimiento seleccionado no existe.'));
            }
            if ((int) $negocioParam->id_usuario_gestor !== (int) $usuario->id_usuario && !$usuario->esAdministrador()) {
                throw new ForbiddenHttpException(Yii::t('app', 'No puedes gestionar servicios de un negocio que no es tuyo.'));
            }
            $model->id_negocio = (int) $negocioParam->id_negocio;
        } elseif (!$usuario->esAdministrador()) {
            $negocioPropio = Negocio::findOne(['id_usuario_gestor' => (int) $usuario->id_usuario]);
            if ($negocioPropio !== null) {
                $model->id_negocio = (int) $negocioPropio->id_negocio;
            }
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $esValido = $model->validate();
            $autorizado = $this->verificarNegocio($model);

            if ($esValido && $autorizado && $model->save(false)) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Servicio creado correctamente.'));
                return $this->redirect(['view', 'id_servicio' => $model->id_servicio]);
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id_servicio)
    {
        $model = $this->findModel($id_servicio);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $esValido = $model->validate();
            $autorizado = $this->verificarNegocio($model);

            if ($esValido && $autorizado && $model->save(false)) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Servicio actualizado correctamente.'));
                return $this->redirect(['view', 'id_servicio' => $model->id_servicio]);
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_servicio)
    {
        $model = $this->findModel($id_servicio);

        try {
            if ($model->delete() !== false) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Servicio eliminado correctamente.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el servicio.'));
                return $this->redirect(['view', 'id_servicio' => $model->id_servicio]);
            }
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar el servicio porque tiene reservas, listas de espera o recursos asociados. Puedes desactivarlo en su lugar.')
            );
            return $this->redirect(['view', 'id_servicio' => $model->id_servicio]);
        }

        return $this->redirect(['index']);
    }

    /**
     * Comprueba que el negocio seleccionado existe y pertenece al gestor autenticado
     */
    protected function verificarNegocio(Servicio $model): bool
    {
        if ($model->hasErrors('id_negocio')) {
            return false;
        }

        $negocio = Negocio::findOne((int) $model->id_negocio);
        if ($negocio === null) {
            return false;
        }

        $usuario = Yii::$app->user->identity;
        if ($usuario === null || ((int) $negocio->id_usuario_gestor !== (int) $usuario->id_usuario && !$usuario->esAdministrador())) {
            throw new ForbiddenHttpException(Yii::t('app', 'No puedes gestionar servicios de un negocio que no es tuyo.'));
        }

        return true;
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

    protected function findModel(int $id_servicio): Servicio
    {
        $model = Servicio::find()
            ->with('negocio')
            ->where(['id_servicio' => $id_servicio])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El servicio solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario !== null && $usuario->esAdministrador();
        $esPropietario = $usuario !== null
            && $model->negocio !== null
            && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este servicio.'));
        }

        return $model;
    }
}