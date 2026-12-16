<?php

namespace app\controllers;

use Yii;
use app\models\HorarioSemanal;
use app\models\HorarioSemanalSearch;
use app\models\ExcepcionCalendario;
use app\models\Negocio;
use app\models\Recurso;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class HorarioSemanalController extends Controller
{
    public function init()
    {
        parent::init();
        $this->setViewPath('@app/views/horario');
    }

    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            // Sección privada exclusiva para gestores de negocio y administradores
                            'actions' => [
                                'index', 'view', 'create', 'update', 'delete',
                                'create-excepcion', 'delete-excepcion',
                            ],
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
                        'delete-excepcion' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new HorarioSemanalSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        // Cargar también las excepciones/festivos de los negocios del gestor para mostrarlos en la misma pantalla
        $usuario = Yii::$app->user->identity;
        $excepcionesQuery = ExcepcionCalendario::find()
            ->joinWith('negocio')
            ->orderBy(['excepcion_calendario.fecha' => SORT_DESC]);

        if (!$usuario->esAdministrador()) {
            $excepcionesQuery->andWhere(['negocio.id_usuario_gestor' => $usuario->id_usuario]);
        }

        $excepcionesProvider = new ActiveDataProvider([
            'query' => $excepcionesQuery,
            'pagination' => ['pageSize' => 15],
        ]);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'excepcionesProvider' => $excepcionesProvider,
        ]);
    }

    public function actionView($id_horario_semanal)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_horario_semanal),
        ]);
    }

    public function actionCreate()
    {
        $model = new HorarioSemanal();
        $usuario = Yii::$app->user->identity;

        // Precargar por defecto el negocio del gestor conectado
        if (!$usuario->esAdministrador()) {
            $negocioPropio = Negocio::findOne(['id_usuario_gestor' => $usuario->id_usuario]);
            if ($negocioPropio !== null) {
                $model->id_negocio = $negocioPropio->id_negocio;
            }
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarNegocioYRecurso($model);

            if ($model->hora_apertura >= $model->hora_cierre) {
                $model->addError('hora_cierre', Yii::t('app', 'La hora de cierre debe ser posterior a la de apertura.'));
            } elseif ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Franja horaria guardada correctamente.'));
                return $this->redirect(['index']);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_horario_semanal)
    {
        $model = $this->findModel($id_horario_semanal);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarNegocioYRecurso($model);

            if ($model->hora_apertura >= $model->hora_cierre) {
                $model->addError('hora_cierre', Yii::t('app', 'La hora de cierre debe ser posterior a la de apertura.'));
            } elseif ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Horario actualizado correctamente.'));
                return $this->redirect(['index']);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_horario_semanal)
    {
        $this->findModel($id_horario_semanal)->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Franja horaria eliminada.'));

        return $this->redirect(['index']);
    }

    /**
     * Alta de día festivo, cierre puntual o franja horaria especial (ExcepcionCalendario)
     */
    public function actionCreateExcepcion()
    {
        $model = new ExcepcionCalendario();
        $usuario = Yii::$app->user->identity;

        if (!$usuario->esAdministrador()) {
            $negocioPropio = Negocio::findOne(['id_usuario_gestor' => $usuario->id_usuario]);
            if ($negocioPropio !== null) {
                $model->id_negocio = $negocioPropio->id_negocio;
            }
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $negocio = Negocio::findOne($model->id_negocio);
            if ($negocio === null || ($negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador())) {
                throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso sobre este negocio.'));
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Excepción de calendario registrada.'));
                return $this->redirect(['index']);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create-excepcion', [
            'model' => $model,
        ]);
    }

    /**
     * Eliminar una excepción de calendario
     */
    public function actionDeleteExcepcion($id_excepcion_calendario)
    {
        $excepcion = ExcepcionCalendario::findOne($id_excepcion_calendario);
        if ($excepcion === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La excepción solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        if ($excepcion->negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para eliminar esta excepción.'));
        }

        $excepcion->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Excepción de calendario eliminada.'));

        return $this->redirect(['index']);
    }

    /**
     * Valida que el negocio pertenece al gestor y que el recurso opcional es de ese negocio
     */
    protected function verificarNegocioYRecurso(HorarioSemanal $model)
    {
        $usuario = Yii::$app->user->identity;
        $negocio = Negocio::findOne($model->id_negocio);

        if ($negocio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El negocio seleccionado no existe.'));
        }
        if ($negocio->id_usuario_gestor !== $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No puedes configurar horarios en un negocio que no es tuyo.'));
        }

        if (!empty($model->id_recurso)) {
            $recurso = Recurso::findOne($model->id_recurso);
            if ($recurso === null || (int)$recurso->id_negocio !== (int)$model->id_negocio) {
                throw new ForbiddenHttpException(Yii::t('app', 'El recurso seleccionado no pertenece a este negocio.'));
            }
        }
    }

    protected function findModel($id_horario_semanal)
    {
        $model = HorarioSemanal::findOne(['id_horario_semanal' => $id_horario_semanal]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = ($model->negocio !== null && $model->negocio->id_usuario_gestor === $usuario->id_usuario);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este horario.'));
        }

        return $model;
    }
}