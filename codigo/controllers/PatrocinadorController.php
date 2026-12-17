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

        // Si es patrocinador, llevarlo a su ficha o al alta de perfil si aún no la ha creado
        if ($usuario->esPatrocinador()) {
            $perfilPropio = Patrocinador::findOne(['id_patrocinador' => (int) $usuario->id_usuario]);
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
        $esAdmin = $usuario->esAdministrador();

        // Evitar que un patrocinador intente crear una segunda ficha de empresa
        if ($usuario->esPatrocinador()) {
            $existente = Patrocinador::findOne(['id_patrocinador' => (int) $usuario->id_usuario]);
            if ($existente !== null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Ya tienes un perfil de patrocinador registrado.'));
                return $this->redirect(['view', 'id_patrocinador' => $existente->id_patrocinador]);
            }
        }

        $model = new Patrocinador();

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Patrocinador']) && is_array($post['Patrocinador'])) {
                unset($post['Patrocinador']['fecha_alta']);
                if (!$esAdmin) {
                    unset($post['Patrocinador']['id_patrocinador']);
                }
            }

            if ($model->load($post)) {
                // Vincular la clave primaria 1:1 con el usuario autenticado
                if (!$esAdmin || empty($model->id_patrocinador)) {
                    $model->id_patrocinador = (int) $usuario->id_usuario;
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Perfil de patrocinador creado correctamente.'));
                    return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
                }
            }
        } else {
            $model->loadDefaultValues();
            if (!$esAdmin) {
                $model->id_patrocinador = (int) $usuario->id_usuario;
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
        $esAdmin = $usuario->esAdministrador();

        $idOriginal = $model->id_patrocinador;
        $fechaAltaOriginal = $model->fecha_alta;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Patrocinador']) && is_array($post['Patrocinador'])) {
                unset($post['Patrocinador']['fecha_alta']);
                if (!$esAdmin) {
                    unset($post['Patrocinador']['id_patrocinador']);
                }
            }

            if ($model->load($post)) {
                $model->fecha_alta = $fechaAltaOriginal;
                if (!$esAdmin) {
                    $model->id_patrocinador = $idOriginal;
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Datos de patrocinador actualizados.'));
                    return $this->redirect(['view', 'id_patrocinador' => $model->id_patrocinador]);
                }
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
        $esAdmin = $usuario->esAdministrador();

        if ($esAdmin) {
            if ($id_patrocinador === null) {
                Yii::$app->session->setFlash('warning', Yii::t('app', 'Debes seleccionar un patrocinador para crear un anuncio.'));
                return $this->redirect(['index']);
            }
            $patrocinador = $this->findModel($id_patrocinador);
        } else {
            $patrocinador = Patrocinador::findOne(['id_patrocinador' => (int) $usuario->id_usuario]);
            if ($patrocinador === null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Primero debes crear tu perfil de patrocinador.'));
                return $this->redirect(['create']);
            }
        }

        $anuncio = new Anuncio();
        $anuncio->loadDefaultValues();
        $anuncio->id_patrocinador = $patrocinador->id_patrocinador;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Anuncio']) && is_array($post['Anuncio']) && !$esAdmin) {
                unset($post['Anuncio']['id_patrocinador'], $post['Anuncio']['prioridad']);
            }

            if ($anuncio->load($post)) {
                // Forzar propiedad y prioridad por defecto si no es administrador
                if (!$esAdmin) {
                    $anuncio->id_patrocinador = $patrocinador->id_patrocinador;
                    $anuncio->prioridad = 0;
                } elseif (empty($anuncio->id_patrocinador)) {
                    $anuncio->id_patrocinador = $patrocinador->id_patrocinador;
                }

                if ($this->validarYPrepararAnuncio($anuncio) && $anuncio->save(false)) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Anuncio creado correctamente.'));
                    return $this->redirect(['view', 'id_patrocinador' => $anuncio->id_patrocinador]);
                }
            }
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
        $esAdmin = $usuario->esAdministrador();

        $patrocinadorOriginal = $anuncio->id_patrocinador;
        $prioridadOriginal = $anuncio->prioridad;

        if ($this->request->isPost) {
            $post = $this->request->post();
            if (isset($post['Anuncio']) && is_array($post['Anuncio']) && !$esAdmin) {
                unset($post['Anuncio']['id_patrocinador'], $post['Anuncio']['prioridad']);
            }

            if ($anuncio->load($post)) {
                if (!$esAdmin) {
                    $anuncio->id_patrocinador = $patrocinadorOriginal;
                    $anuncio->prioridad = $prioridadOriginal;
                }

                if ($this->validarYPrepararAnuncio($anuncio) && $anuncio->save(false)) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Anuncio actualizado correctamente.'));
                    return $this->redirect(['view', 'id_patrocinador' => $anuncio->id_patrocinador]);
                }
            }
        }

        return $this->render('editar-anuncio', [
            'model' => $anuncio,
            'patrocinador' => $anuncio->patrocinador,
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
     * Redirige al destino configurado en el anuncio (evento, negocio, sector o web del patrocinador)
     */
    public function actionClic($id_anuncio)
    {
        $anuncio = Anuncio::findOne(['id_anuncio' => $id_anuncio]);
        if ($anuncio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El anuncio solicitado no existe.'));
        }

        $ahora = date('Y-m-d H:i:s');
        $esVigente = ((int) $anuncio->visible === 1 && $anuncio->fecha_inicio <= $ahora && $anuncio->fecha_fin >= $ahora);

        $usuario = Yii::$app->user->identity;
        $puedeVerInactivo = ($usuario !== null && (
            $usuario->esAdministrador() || (int) $anuncio->id_patrocinador === (int) $usuario->id_usuario
        ));

        if (!$esVigente && !$puedeVerInactivo) {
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

        $patrocinador = $anuncio->patrocinador;
        if ($patrocinador !== null && $this->esUrlHttpValida($patrocinador->web_url)) {
            return $this->redirect(trim((string) $patrocinador->web_url));
        }

        return $this->redirect(['/site/index']);
    }

    /**
     * Normaliza campos opcionales/fechas y valida el CHECK (fecha_fin >= fecha_inicio)
     */
    protected function validarYPrepararAnuncio(Anuncio $anuncio)
    {
        foreach (['id_negocio', 'id_sector', 'id_evento'] as $attr) {
            if ($anuncio->$attr === '' || $anuncio->$attr === '0' || $anuncio->$attr === 0) {
                $anuncio->$attr = null;
            }
        }

        $anuncio->fecha_inicio = $this->normalizarFechaHora($anuncio->fecha_inicio);
        $anuncio->fecha_fin = $this->normalizarFechaHora($anuncio->fecha_fin);

        $esValido = $anuncio->validate();

        if (
            $this->esFechaHoraValida($anuncio->fecha_inicio)
            && $this->esFechaHoraValida($anuncio->fecha_fin)
            && $anuncio->fecha_fin < $anuncio->fecha_inicio
            && !$anuncio->hasErrors('fecha_fin')
        ) {
            $anuncio->addError('fecha_fin', Yii::t('app', 'La fecha de fin no puede ser anterior a la fecha de inicio.'));
            $esValido = false;
        }

        return $esValido;
    }

    protected function normalizarFechaHora($valor)
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        $limpio = str_replace('T', ' ', $valor);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            $dt = \DateTime::createFromFormat($fmt, $limpio);
            $errors = \DateTime::getLastErrors();
            $sinErrores = ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
            if ($dt !== false && $sinErrores) {
                return $dt->format('Y-m-d H:i:s');
            }
        }

        return $valor;
    }

    protected function esFechaHoraValida($valor)
    {
        if (empty($valor) || !is_string($valor)) {
            return false;
        }

        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $valor);
        $errors = \DateTime::getLastErrors();
        $sinErrores = ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));

        return $dt !== false && $sinErrores && $dt->format('Y-m-d H:i:s') === $valor;
    }

    protected function esUrlHttpValida($url)
    {
        $url = trim((string) $url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return false;
        }
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    protected function findAnuncio($id_anuncio)
    {
        $anuncio = Anuncio::findOne(['id_anuncio' => $id_anuncio]);
        if ($anuncio === null) {
            throw new NotFoundHttpException(Yii::t('app', 'El anuncio solicitado no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esPropietario = ($usuario !== null && (int) $anuncio->id_patrocinador === (int) $usuario->id_usuario);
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
        $esPropietario = ($usuario !== null && (int) $model->id_patrocinador === (int) $usuario->id_usuario);
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());

        if (!$esPropietario && !$esAdmin) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para acceder a este perfil de patrocinador.'));
        }

        return $model;
    }
}