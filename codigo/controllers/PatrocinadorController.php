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
use yii\db\IntegrityException;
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
                            'actions' => ['clic'],
                            'allow' => true,
                            'roles' => ['?', '@'],
                        ],
                        [
                            'actions' => [
                                'index', 'view', 'create', 'update', 'delete',
                                'crear-anuncio', 'editar-anuncio', 'eliminar-anuncio',
                            ],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function () {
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

        if ($usuario->esPatrocinador()) {
            $perfilPropio = Patrocinador::findOne((int) $usuario->id_usuario);
            if ($perfilPropio !== null) {
                return $this->redirect(['view', 'id_patrocinador' => $perfilPropio->id_patrocinador]);
            }
            Yii::$app->session->setFlash('info', Yii::t('app', 'Completa tu perfil de patrocinador para empezar a publicar anuncios.'));
            return $this->redirect(['create']);
        }

        $searchModel = new PatrocinadorSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView(int $id_patrocinador)
    {
        $model = $this->findModel($id_patrocinador);

        $anunciosProvider = new ActiveDataProvider([
            'query' => Anuncio::find()
                ->with(['negocio', 'sector', 'evento'])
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
        $esAdmin = $usuario->esAdministrador();

        if ($usuario->esPatrocinador()) {
            $existente = Patrocinador::findOne((int) $usuario->id_usuario);
            if ($existente !== null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes un perfil de patrocinador registrado.'));
                return $this->redirect(['view', 'id_patrocinador' => $existente->id_patrocinador]);
            }
        }

        $model = new Patrocinador([
            'scenario' => $esAdmin ? Patrocinador::SCENARIO_ADMIN_CREATE : Patrocinador::SCENARIO_DEFAULT,
        ]);
        $model->loadDefaultValues();

        if (!$esAdmin) {
            $model->id_patrocinador = (int) $usuario->id_usuario;
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            try {
                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Perfil de patrocinador creado correctamente.'));
                    return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
                }
            } catch (IntegrityException $e) {
                if (!$esAdmin) {
                    $existente = Patrocinador::findOne((int) $usuario->id_usuario);
                    if ($existente !== null) {
                        Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes un perfil de patrocinador registrado.'));
                        return $this->redirect(['view', 'id_patrocinador' => $existente->id_patrocinador]);
                    }
                }
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo crear el perfil porque ya existe un registro con esos datos (usuario o NIF/CIF).'));
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id_patrocinador)
    {
        $model = $this->findModel($id_patrocinador);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Datos de patrocinador actualizados.'));
            return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id_patrocinador)
    {
        $model = $this->findModel($id_patrocinador);

        try {
            if ($model->delete() !== false) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Perfil de patrocinador eliminado.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el perfil de patrocinador.'));
                return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
            }
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se puede eliminar el perfil porque tiene anuncios u otros registros asociados.'));
            return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
        }

        return $this->redirect(['index']);
    }

    public function actionCrearAnuncio(?int $id_patrocinador = null)
    {
        $usuario = Yii::$app->user->identity;
        $esAdmin = $usuario->esAdministrador();

        if ($esAdmin) {
            if ($id_patrocinador === null) {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Debes seleccionar un patrocinador para crear un anuncio.'));
                return $this->redirect(['index']);
            }
            $patrocinador = $this->findModel($id_patrocinador);
        } else {
            $patrocinador = Patrocinador::findOne((int) $usuario->id_usuario);
            if ($patrocinador === null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Primero debes crear tu perfil de patrocinador.'));
                return $this->redirect(['create']);
            }
        }

        $anuncio = new Anuncio([
            'scenario' => $esAdmin ? Anuncio::SCENARIO_ADMIN : Anuncio::SCENARIO_DEFAULT,
        ]);
        $anuncio->loadDefaultValues();
        $anuncio->id_patrocinador = $patrocinador->id_patrocinador;

        if ($this->request->isPost && $anuncio->load($this->request->post()) && $anuncio->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Anuncio creado correctamente.'));
            return $this->redirect(['view', 'id_patrocinador' => $anuncio->id_patrocinador]);
        }

        return $this->render('crear-anuncio', [
            'model' => $anuncio,
            'patrocinador' => $patrocinador,
        ]);
    }

    public function actionEditarAnuncio(int $id_anuncio)
    {
        $anuncio = $this->findAnuncio($id_anuncio);
        $anuncio->scenario = Yii::$app->user->identity->esAdministrador()
            ? Anuncio::SCENARIO_ADMIN
            : Anuncio::SCENARIO_DEFAULT;

        if ($this->request->isPost && $anuncio->load($this->request->post()) && $anuncio->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Anuncio actualizado correctamente.'));
            return $this->redirect(['view', 'id_patrocinador' => $anuncio->id_patrocinador]);
        }

        return $this->render('editar-anuncio', [
            'model' => $anuncio,
            'patrocinador' => $anuncio->patrocinador,
        ]);
    }

    public function actionEliminarAnuncio(int $id_anuncio)
    {
        $anuncio = $this->findAnuncio($id_anuncio);
        $idPatrocinador = $anuncio->id_patrocinador;

        if ($anuncio->delete() !== false) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Anuncio eliminado.'));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo eliminar el anuncio.'));
        }

        return $this->redirect(['view', 'id_patrocinador' => $idPatrocinador]);
    }

    public function actionClic(int $id_anuncio)
    {
        $anuncio = Anuncio::find()
            ->with('patrocinador')
            ->where(['id_anuncio' => $id_anuncio])
            ->one();

        if ($anuncio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El anuncio solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $puedeVerInactivo = $usuario !== null && (
            $usuario->esAdministrador() || (int) $anuncio->id_patrocinador === (int) $usuario->id_usuario
        );

        if (!$anuncio->esVigente() && !$puedeVerInactivo) {
            throw new NotFoundHttpException(Yii::t('app', 'Este anuncio no está disponible actualmente.'));
        }

        if (!empty($anuncio->id_evento)) {
            return $this->redirect(['/evento/view', 'id_evento' => $anuncio->id_evento]);
        }
        if (!empty($anuncio->id_negocio)) {
            return $this->redirect(['/negocio/view', 'id_negocio' => $anuncio->id_negocio]);
        }
        if (!empty($anuncio->id_sector)) {
            return $this->redirect(['/negocio/index', 'NegocioSearch' => ['id_sector' => $anuncio->id_sector]]);
        }

        $webUrl = trim((string) ($anuncio->patrocinador->web_url ?? ''));
        if ($webUrl !== '' && preg_match('#^https?://#i', $webUrl) && filter_var($webUrl, FILTER_VALIDATE_URL) !== false) {
            return $this->redirect($webUrl);
        }

        return $this->redirect(['/site/index']);
    }

    protected function verificarPropietarioOAdmin(int $idPropietario, string $mensaje): void
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null || (!$usuario->esAdministrador() && (int) $usuario->id_usuario !== $idPropietario)) {
            throw new ForbiddenHttpException($mensaje);
        }
    }

    protected function findAnuncio(int $id_anuncio): Anuncio
    {
        $anuncio = Anuncio::findOne($id_anuncio);
        if ($anuncio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El anuncio solicitado no existe.'));
        }

        $this->verificarPropietarioOAdmin((int) $anuncio->id_patrocinador, Yii::t('app', 'No tienes permiso para gestionar este anuncio.'));
        return $anuncio;
    }

    protected function findModel(int $id_patrocinador): Patrocinador
    {
        $model = Patrocinador::findOne($id_patrocinador);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $this->verificarPropietarioOAdmin((int) $model->id_patrocinador, Yii::t('app', 'No tienes permiso para acceder a este perfil de patrocinador.'));
        return $model;
    }
}