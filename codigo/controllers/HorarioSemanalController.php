<?php

namespace app\controllers;

use Yii;
use app\models\HorarioSemanal;
use app\models\HorarioSemanalSearch;
use app\models\ExcepcionCalendario;
use app\models\Negocio;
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

<<<<<<< HEAD
    /**
     * @inheritDoc
     */
=======
>>>>>>> cambios-modelos-controladores
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            'actions' => [
                                'index', 'view', 'create', 'update', 'delete',
                                'create-excepcion', 'delete-excepcion',
                            ],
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

        $usuario = Yii::$app->user->identity;
        $excepcionesQuery = ExcepcionCalendario::find();

        if ($usuario->esAdministrador()) {
            $excepcionesQuery->with('negocio');
        } else {
            $excepcionesQuery->joinWith('negocio')
                ->andWhere(['negocio.id_usuario_gestor' => (int) $usuario->id_usuario]);
        }

        $excepcionesSort = [];
        foreach ((new ExcepcionCalendario())->attributes() as $attr) {
            $excepcionesSort[$attr] = [
                'asc' => ["excepcion_calendario.$attr" => SORT_ASC],
                'desc' => ["excepcion_calendario.$attr" => SORT_DESC],
            ];
        }

        $excepcionesProvider = new ActiveDataProvider([
            'query' => $excepcionesQuery,
            'pagination' => [
                'pageSize' => 15,
                'pageParam' => 'excepcion-page',
                'pageSizeParam' => 'excepcion-per-page',
            ],
            'sort' => [
                'sortParam' => 'excepcion-sort',
                'attributes' => $excepcionesSort,
                'defaultOrder' => ['fecha' => SORT_DESC],
            ],
        ]);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'excepcionesProvider' => $excepcionesProvider,
        ]);
    }

    public function actionView(int $id_horario_semanal)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_horario_semanal),
        ]);
    }

    public function actionCreate()
    {
        $model = new HorarioSemanal();
        $model->loadDefaultValues();
        $this->precargarNegocioGestor($model);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarPermisoNegocio($model->id_negocio, Yii::t('app', 'No puedes configurar horarios en un negocio que no es tuyo.'));
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Franja horaria guardada correctamente.'));
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id_horario_semanal)
    {
        $model = $this->findModel($id_horario_semanal);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarPermisoNegocio($model->id_negocio, Yii::t('app', 'No puedes configurar horarios en un negocio que no es tuyo.'));
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Horario actualizado correctamente.'));
                return $this->redirect(['index']);
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_horario_semanal)
    {
        $this->findModel($id_horario_semanal)->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Franja horaria eliminada.'));

        return $this->redirect(['index']);
    }

    public function actionCreateExcepcion()
    {
        $model = new ExcepcionCalendario();
        $model->loadDefaultValues();
        $this->precargarNegocioGestor($model);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $this->verificarPermisoNegocio($model->id_negocio, Yii::t('app', 'No tienes permiso sobre este negocio.'));
            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Excepción de calendario registrada.'));
                return $this->redirect(['index']);
            }
        }

        return $this->render('create-excepcion', ['model' => $model]);
    }

    public function actionDeleteExcepcion(int $id_excepcion_calendario)
    {
        $excepcion = ExcepcionCalendario::find()
            ->with('negocio')
            ->where(['id_excepcion_calendario' => $id_excepcion_calendario])
            ->one();

        if ($excepcion === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La excepción solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = $excepcion->negocio !== null
            && (int) $excepcion->negocio->id_usuario_gestor === (int) $usuario->id_usuario;

        if (!$esPropietario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para eliminar esta excepción.'));
        }

        $excepcion->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Excepción de calendario eliminada.'));

        return $this->redirect(['index']);
    }

    protected function precargarNegocioGestor($model): void
    {
        $usuario = Yii::$app->user->identity;
        if (!$usuario->esAdministrador()) {
            $negocioPropio = Negocio::findOne(['id_usuario_gestor' => (int) $usuario->id_usuario]);
            if ($negocioPropio !== null) {
                $model->id_negocio = $negocioPropio->id_negocio;
            }
        }
    }

    /**
     * Comprueba propiedad solo cuando llega un id_negocio numérico existente;
     * los vacíos o inexistentes se dejan a las reglas required/exist del modelo.
     */
    protected function verificarPermisoNegocio($idNegocio, string $mensaje): void
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario->esAdministrador() || !is_numeric($idNegocio)) {
            return;
        }

        $negocio = Negocio::findOne((int) $idNegocio);
        if ($negocio !== null && (int) $negocio->id_usuario_gestor !== (int) $usuario->id_usuario) {
            throw new ForbiddenHttpException($mensaje);
        }
    }

    protected function findModel(int $id_horario_semanal): HorarioSemanal
    {
        $model = HorarioSemanal::find()
            ->with('negocio')
            ->where(['id_horario_semanal' => $id_horario_semanal])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = $model->negocio !== null
            && (int) $model->negocio->id_usuario_gestor === (int) $usuario->id_usuario;

        if (!$esPropietario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este horario.'));
        }

        return $model;
    }
}