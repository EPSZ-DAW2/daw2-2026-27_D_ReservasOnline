<?php

namespace app\controllers;

use Yii;
use app\models\Incidencia;
use app\models\IncidenciaSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\HtmlPurifier;

class IncidenciaController extends Controller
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
                            // Usuarios registrados (@) acceden a su bandeja, envían consultas y borran sus avisos
                            'actions' => ['index', 'view', 'create', 'delete', 'marcar-leida'],
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                        [
                            // Solo el administrador puede editar registros o aceptar/cerrar incidencias de moderación
                            'actions' => ['update', 'aceptar'],
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $u = Yii::$app->user->identity;
                                return $u && $u->esAdministrador();
                            },
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'marcar-leida' => ['POST'],
                        'aceptar' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionIndex()
    {
        $searchModel = new IncidenciaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        // Si el usuario actual es el destinatario y aún no la había leído, marcar fecha_lectura
        if ($model->id_usuario_destino === Yii::$app->user->id && $model->fecha_lectura === null) {
            $model->fecha_lectura = date('Y-m-d H:i:s');
            $model->save(false, ['fecha_lectura']);
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Envío de consulta a administración (usuarios) o envío de aviso/notificación (admin)
     */
    public function actionCreate()
    {
        $model = new Incidencia();
        $usuario = Yii::$app->user->identity;

        // Valores por defecto para consultas de usuarios normales
        if (!$usuario->esAdministrador()) {
            $model->clase = 'C'; // C = Consulta
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->texto = HtmlPurifier::process($model->texto);

            if (!$usuario->esAdministrador()) {
                // Evitar que un usuario manipule el formulario para suplantar remitente o enviar bloqueos
                $model->id_usuario_origen = $usuario->id_usuario;
                $model->id_usuario_destino = null; // Va a la cola de administración
                if (!in_array($model->clase, ['C', 'D'])) {
                    $model->clase = 'C';
                }
            } else {
                // Si es administrador, su ID figura como origen si no se deja como mensaje del sistema
                if (empty($model->id_usuario_origen)) {
                    $model->id_usuario_origen = $usuario->id_usuario;
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Mensaje enviado correctamente.'));
                return $this->redirect(['index']);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Marcar manualmente una notificación como leída desde la bandeja
     */
    public function actionMarcarLeida($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if ($model->id_usuario_destino === Yii::$app->user->id && $model->fecha_lectura === null) {
            $model->fecha_lectura = date('Y-m-d H:i:s');
            $model->save(false, ['fecha_lectura']);
        }

        return $this->redirect(['index']);
    }

    /**
     * Aceptar / dar por revisada una denuncia o consulta en la cola de moderación (solo Admin)
     */
    public function actionAceptar($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if ($model->fecha_aceptacion_moderador === null) {
            $model->fecha_aceptacion_moderador = date('Y-m-d H:i:s');
            $model->save(false, ['fecha_aceptacion_moderador']);
            Yii::$app->session->setFlash('success', Yii::t('app', 'Incidencia marcada como revisada y aceptada.'));
        }

        return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
    }

    public function actionUpdate($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->texto = HtmlPurifier::process($model->texto);
            if ($model->save()) {
                return $this->redirect(['view', 'id_incidencia' => $model->id_incidencia]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id_incidencia)
    {
        $model = $this->findModel($id_incidencia);
        $usuario = Yii::$app->user->identity;

        // Un usuario normal solo puede borrar notificaciones recibidas en su bandeja, nunca denuncias enviadas
        if (!$usuario->esAdministrador() && $model->id_usuario_destino !== $usuario->id_usuario) {
            throw new ForbiddenHttpException(Yii::t('app', 'No puedes eliminar este registro.'));
        }

        $model->delete();
        Yii::$app->session->setFlash('info', Yii::t('app', 'Registro eliminado de la bandeja.'));

        return $this->redirect(['index']);
    }

    protected function findModel($id_incidencia)
    {
        $model = Incidencia::findOne(['id_incidencia' => $id_incidencia]);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'La página solicitada no existe.'));
        }

        $usuario = Yii::$app->user->identity;
        $esAdmin = ($usuario !== null && $usuario->esAdministrador());
        $esDestinatario = ($usuario !== null && $model->id_usuario_destino === $usuario->id_usuario);
        $esRemitente = ($usuario !== null && $model->id_usuario_origen === $usuario->id_usuario);

        if (!$esAdmin && !$esDestinatario && !$esRemitente) {
            throw new ForbiddenHttpException(Yii::t('app', 'No tienes permiso para ver esta incidencia.'));
        }

        return $model;
    }
}