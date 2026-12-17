<?php

namespace app\controllers;

use Yii;
use app\models\Negocio;
use app\models\NegocioSearch;
use app\models\Seguimiento;
use app\models\Incidencia;
use app\models\Configuracion;
use yii\db\IntegrityException;
use yii\helpers\Inflector;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class NegocioController extends Controller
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
                            // Invitados (?) y usuarios logueados (@) pueden explorar y ver fichas
                            'actions' => ['index', 'view'],
                            'allow' => true,
                            'roles' => ['?', '@'],
                        ],
                        [
                            // Cualquier usuario registrado puede seguir o denunciar un negocio
                            'actions' => ['seguir', 'denunciar'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo gestores y administradores crean, editan o eliminan negocios
                            'actions' => ['create', 'update', 'delete'],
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
                        'seguir' => ['POST'],
                        'denunciar' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new NegocioSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id_negocio)
    {
        $model = $this->findModel($id_negocio);

        // Comprobar si el usuario actual sigue este negocio para pintar el botón en la vista
        $siguiendo = false;
        if (!Yii::$app->user->isGuest) {
            $siguiendo = Seguimiento::find()
                ->where([
                    'id_usuario' => Yii::$app->user->id,
                    'id_negocio' => $model->id_negocio,
                ])
                ->exists();
        }

        return $this->render('view', [
            'model' => $model,
            'siguiendo' => $siguiendo,
        ]);
    }

    public function actionCreate()
    {
        $model = new Negocio();
        $usuario = Yii::$app->user->identity;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Forzar propietario y estado inicial si no es administrador
            if (!$usuario->esAdministrador()) {
                $model->id_usuario_gestor = $usuario->id_usuario;
                $model->activo = 1;
            } elseif (empty($model->id_usuario_gestor)) {
                $model->id_usuario_gestor = $usuario->id_usuario;
            }

            // Autogenerar slug único si el formulario no lo envía o viene vacío
            if (empty($model->slug) && trim((string) $model->nombre) !== '') {
                $model->slug = $this->generarSlugUnico($model->nombre);
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Establecimiento creado correctamente.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $this->verificarPropietario($model);
        $usuario = Yii::$app->user->identity;

        // Guardar valores protegidos antes de cargar el POST
        $propietarioOriginal = $model->id_usuario_gestor;
        $activoOriginal = $model->activo;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Impedir que un gestor cambie el dueño o levante una desactivación del administrador
            if (!$usuario->esAdministrador()) {
                $model->id_usuario_gestor = $propietarioOriginal;
                $model->activo = $activoOriginal;
            }

            if (empty($model->slug) && trim((string) $model->nombre) !== '') {
                $model->slug = $this->generarSlugUnico($model->nombre, (int) $model->id_negocio);
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Datos del negocio actualizados.'));
                return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $this->verificarPropietario($model);

        try {
            $model->delete();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Negocio eliminado correctamente.'));
        } catch (IntegrityException $e) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'No se puede eliminar el establecimiento porque tiene reservas o registros asociados. Puedes desactivarlo en su lugar.')
            );
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        return $this->redirect(['index']);
    }

    /**
     * Seguir o dejar de seguir un negocio (tabla seguimiento)
     */
    public function actionSeguir($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $userId = (int) Yii::$app->user->id;

        $seguimiento = Seguimiento::findOne([
            'id_usuario' => $userId,
            'id_negocio' => $model->id_negocio,
        ]);

        if ($seguimiento !== null) {
            $seguimiento->delete();
            Yii::$app->session->setFlash('info', Yii::t('app', 'Has dejado de seguir a {nombre}.', ['nombre' => $model->nombre]));
        } else {
            $nuevo = new Seguimiento();
            $nuevo->id_usuario = $userId;
            $nuevo->id_negocio = $model->id_negocio;
            if ($nuevo->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Ahora sigues a {nombre}.', ['nombre' => $model->nombre]));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar el seguimiento.'));
            }
        }

        return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
    }

    /**
     * Denunciar un negocio (tabla incidencia) y desactivarlo si alcanza el umbral
     */
    public function actionDenunciar($id_negocio)
    {
        $model = $this->findModel($id_negocio);
        $userId = (int) Yii::$app->user->id;
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if ((int) $model->id_usuario_gestor === $userId) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'No puedes denunciar tu propio establecimiento.'));
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        $yaDenunciado = Incidencia::find()
            ->where([
                'clase' => Incidencia::CLASE_DENUNCIA,
                'id_negocio' => $model->id_negocio,
                'id_usuario_origen' => $userId,
                'id_comentario' => null,
                'id_reserva' => null,
                'fecha_aceptacion_moderador' => null,
            ])
            ->exists();

        if ($yaDenunciado) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes una denuncia pendiente sobre este establecimiento.'));
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        $denuncia = new Incidencia();
        $denuncia->clase = 'D';
        $denuncia->texto = Yii::t('app', 'Denuncia sobre el negocio #{id} ("{nombre}").', [
            'id' => $model->id_negocio,
            'nombre' => $model->nombre,
        ]);
        $denuncia->id_usuario_origen = $userId;
        $denuncia->id_usuario_destino = null; // Cola de moderación
        $denuncia->id_negocio = $model->id_negocio;

        if (!$denuncia->save(false)) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'No se pudo registrar la denuncia.'));
            return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
        }

        $numDenuncias = (int) Incidencia::find()
            ->where([
                'clase' => 'D',
                'id_negocio' => $model->id_negocio,
                'id_comentario' => null,
                'id_reserva' => null,
                'fecha_aceptacion_moderador' => null,
            ])
            ->count();

        $cfg = Configuracion::findOne(['variable' => 'numero_denuncias_bloqueo']);
        $umbral = ($cfg !== null && (int) $cfg->valor > 0) ? (int) $cfg->valor : 5;

        if ($numDenuncias >= $umbral && (int) $model->activo === 1) {
            $model->activo = 0;
            $model->save(false, ['activo']);

            $bloqueo = new Incidencia();
            $bloqueo->clase = Incidencia::CLASE_BLOQUEO;
            $bloqueo->texto = Yii::t('app', 'Negocio #{id} ("{nombre}") desactivado automáticamente al alcanzar {n} denuncias.', [
                'id' => $model->id_negocio,
                'nombre' => $model->nombre,
                'n' => $numDenuncias,
            ]);
            $bloqueo->id_usuario_origen = null; // Generado por el sistema
            $bloqueo->id_usuario_destino = null; // Cola de moderación
            $bloqueo->id_negocio = $model->id_negocio;
            $bloqueo->save(false);
        }

        Yii::$app->session->setFlash('info', Yii::t('app', 'Tu denuncia ha sido registrada y será revisada por un administrador.'));

        // Si el negocio acaba de quedar inactivo, evitar devolver un 404 al denunciante
        if (!(int) $model->activo && !$esAdmin) {
            return $this->redirect(['index']);
        }

        return $this->redirect(['view', 'id_negocio' => $model->id_negocio]);
    }

    /**
     * Genera un slug único respetando el máximo de 170 caracteres de la columna slug
     */
    protected function generarSlugUnico($nombre, $excluirId = null)
    {
        $base = Inflector::slug((string) $nombre);
        if ($base === '') {
            $base = 'negocio';
        }
        $base = substr($base, 0, 160);
        $slug = $base;
        $contador = 2;

        while (true) {
            $query = Negocio::find()->where(['slug' => $slug]);
            if ($excluirId !== null) {
                $query->andWhere(['!=', 'id_negocio', $excluirId]);
            }
            if (!$query->exists()) {
                return $slug;
            }
            $sufijo = '-' . $contador;
            $slug = substr($base, 0, 170 - strlen($sufijo)) . $sufijo;
            $contador++;
        }
    }

    /**
     * Verifica que el usuario logueado es el propietario del negocio o administrador
     */
    protected function verificarPropietario(Negocio $model)
    {
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Debes iniciar sesión.'));
        }
        if ((int) $model->id_usuario_gestor !== (int) $usuario->id_usuario && !$usuario->esAdministrador()) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para gestionar este establecimiento.'));
        }
    }

    protected function findModel($id_negocio)
    {
        $model = Negocio::findOne(['id_negocio' => $id_negocio]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El establecimiento solicitado no existe.'));
        }

        // Si el negocio está inactivo, solo lo ven su dueño o el administrador
        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esPropietario = ($usuario !== null && (int) $model->id_usuario_gestor === (int) $usuario->id_usuario);

        if (!(int) $model->activo && !$esAdmin && !$esPropietario) {
            throw new NotFoundHttpException(Yii::t('app', 'Este establecimiento no está disponible actualmente.'));
        }

        return $model;
    }
}