<?php

namespace app\controllers;

use Yii;
use app\models\Patrocinador;
use app\models\PatrocinadorSearch;
use app\models\Anuncio;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class PatrocinadorController extends Controller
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
                            // Cualquier visitante (?) o usuario (@) puede hacer clic en un banner publicado
                            'actions' => ['clic'],
                            'allow' => true,
                            'roles' => ['?', '@'],
                        ],
                        [
                            // Solo patrocinadores y administradores gestionan perfiles y anuncios
                            'actions' => [
                                'index', 'view', 'create', 'update', 'delete',
                                'crear-anuncio', 'editar-anuncio', 'eliminar-anuncio',
                            ],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && ($u->esPatrocinador() || $u->esAdministrador());
                            },
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'eliminar-anuncio' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $usuario = Yii::$app->user->identity;

        // Si es patrocinador y ya tiene su perfil creado, llevarlo directo a su ficha y anuncios
        if ($usuario->esPatrocinador()) {
            $perfilPropio = Patrocinador::findOne(['id_patrocinador' => $usuario->id_usuario]);
            if ($perfilPropio !== null) {
                return $this->redirect(['view', 'id_patrocinador' => $perfilPropio->id_patrocinador]);
            }
        }

        $searchModel = new PatrocinadorSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id_patrocinador)
    {
        $model = $this->findModel($id_patrocinador);

        // Cargar también los anuncios asociados a este patrocinador
        $anunciosProvider = new ActiveDataProvider([
            'query' => Anuncio::find()
                ->where(['id_patrocinador' => $model->id_patrocinador])
                ->orderBy(['id_anuncio' => SORT_DESC]),
            'pagination' => ['pageSize' => 10],
        ]);

        return $this->render('view', [
            'model' => $model,
            'anunciosProvider' => $anunciosProvider,
        ]);
    }

    public function actionCreate()
    {
        $usuario = Yii::$app->user->identity;

        // Evitar que un patrocinador intente crear una segunda ficha de empresa
        if ($usuario->esPatrocinador()) {
            $existente = Patrocinador::findOne(['id_patrocinador' => $usuario->id_usuario]);
            if ($existente !== null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes un perfil de patrocinador registrado.'));
                return $this->redirect(['view', 'id_patrocinador' => $existente->id_patrocinador]);
            }
        }

        $model = new Patrocinador();

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Vincular la clave primaria 1:1 con el usuario autenticado
            if (!$usuario->esAdministrador() || empty($model->id_patrocinador)) {
                $model->id_patrocinador = $usuario->id_usuario;
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Perfil de patrocinador creado correctamente.'));
                return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
            }
        } else {
            $model->loadDefaultValues();
            if (!$usuario->esAdministrador()) {
                $model->id_patrocinador = $usuario->id_usuario;
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_patrocinador)
    {
        $model = $this->findModel($id_patrocinador);
        $usuario = Yii::$app->user->identity;
        $idOriginal = $model->id_patrocinador;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Impedir que un patrocinador cambie su ID asociado en el formulario
            if (!$usuario->esAdministrador()) {
                $model->id_patrocinador = $idOriginal;
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Datos de patrocinador actualizados.'));
                return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_patrocinador)
    {
        $this->findModel($id_patrocinador)->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Perfil de patrocinador eliminado.'));

        return $this->redirect(['index']);
    }

    /**
     * Crear un nuevo anuncio vinculado al patrocinador
     */
    public function actionCrearAnuncio($id_patrocinador = null)
    {
        $usuario = Yii::$app->user->identity;
        $targetId = ($usuario->esAdministrador() && $id_patrocinador !== null)
            ? (int) $id_patrocinador
            : $usuario->id_usuario;

        $patrocinador = $this->findModel($targetId);

        $anuncio = new Anuncio();
        $anuncio->id_patrocinador = $patrocinador->id_patrocinador;

        if ($this->request->isPost && $anuncio->load($this->request->post())) {
            // Forzar propiedad y reiniciar contadores si no es administrador
            if (!$usuario->esAdministrador()) {
                $anuncio->id_patrocinador = $patrocinador->id_patrocinador;
            }

            if ($anuncio->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Anuncio creado correctamente.'));
                return $this->redirect(['view', 'id_patrocinador' => $patrocinador->id_patrocinador]);
            }
        } else {
            $anuncio->loadDefaultValues();
        }

        return $this->render('crear-anuncio', [
            'model' => $anuncio,
            'patrocinador' => $patrocinador,
        ]);
    }

    /**
     * Editar un anuncio existente comprobando que pertenece al patrocinador
     */
    public function actionEditarAnuncio($id_anuncio)
    {
        $anuncio = $this->findAnuncio($id_anuncio);
        $usuario = Yii::$app->user->identity;
        $patrocinadorOriginal = $anuncio->id_patrocinador;

        if ($this->request->isPost && $anuncio->load($this->request->post())) {
            if (!$usuario->esAdministrador()) {
                $anuncio->id_patrocinador = $patrocinadorOriginal;
            }

            if ($anuncio->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Anuncio actualizado correctamente.'));
                return $this->redirect(['view', 'id_patrocinador' => $anuncio->id_patrocinador]);
            }
        }

        return $this->render('editar-anuncio', [
            'model' => $anuncio,
        ]);
    }

    /**
     * Eliminar un anuncio
     */
    public function actionEliminarAnuncio($id_anuncio)
    {
        $anuncio = $this->findAnuncio($id_anuncio);
        $idPatrocinador = $anuncio->id_patrocinador;
        $anuncio->delete();

        Yii::$app->session->setFlash('info', Yii::t('app', 'Anuncio eliminado.'));
        return $this->redirect(['view', 'id_patrocinador' => $idPatrocinador]);
    }

    /**
     * Contabiliza el clic en un banner publicitario y redirige a la URL de destino
     */
    public function actionClic($id_anuncio)
    {
        $anuncio = Anuncio::findOne(['id_anuncio' => $id_anuncio]);
        if ($anuncio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El anuncio solicitado no existe.'));
        }

        // Incrementar contador de clics si existe la columna en el modelo
        if ($anuncio->hasAttribute('clicks')) {
            $anuncio->updateCounters(['clicks' => 1]);
        }

        $destino = !empty($anuncio->url_destino) ? $anuncio->url_destino : ['/site/index'];
        return $this->redirect($destino);
    }

    protected function findAnuncio($id_anuncio)
    {
        $anuncio = Anuncio::findOne(['id_anuncio' => $id_anuncio]);
        if ($anuncio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El anuncio solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = ($usuario !== null && (int)$anuncio->id_patrocinador === (int)$usuario->id_usuario);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para gestionar este anuncio.'));
        }

        return $anuncio;
    }

    protected function findModel($id_patrocinador)
    {
        $model = Patrocinador::findOne(['id_patrocinador' => $id_patrocinador]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = ($usuario !== null && (int)$model->id_patrocinador === (int)$usuario->id_usuario);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este perfil de patrocinador.'));
        }

        return $model;
    }
}