<?php

namespace app\controllers;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\filters\ContentNegotiator;
use yii\filters\Cors;
use yii\filters\VerbFilter;
use app\models\Negocio;
use app\models\Servicio;
use app\models\Sector;
use app\models\Anuncio;
use app\models\Reserva;

class ApiController extends Controller
{
    /**
     * Configura formato JSON, CORS y verbos HTTP permitidos.
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // Forzar respuesta en JSON
        $behaviors['contentNegotiator'] = [
            'class' => ContentNegotiator::class,
            'formats' => [
                'application/json' => Response::FORMAT_JSON,
            ],
        ];

        // Permitir peticiones desde otros orígenes (frontend / móvil)
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
        ];

        // Restringir los métodos HTTP por acción
        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => [
                'negocios' => ['GET'],
                'negocio' => ['GET'],
                'servicios' => ['GET'],
                'sectores' => ['GET'],
                'anuncios' => ['GET'],
                'crear-reserva' => ['POST'],
            ],
        ];

        return $behaviors;
    }

    /**
     * GET /api/negocios?ciudad=Madrid&id_sector=1
     * Lista negocios activos con filtros opcionales.
     */
    public function actionNegocios($ciudad = null, $id_sector = null)
    {
        $query = Negocio::find()->where(['activo' => 1]);

        if (!empty($ciudad)) {
            $query->andWhere(['like', 'ciudad', $ciudad]);
        }

        if (!empty($id_sector)) {
            $query->andWhere(['id_sector' => (int)$id_sector]);
        }

        return $query->orderBy(['nombre' => SORT_ASC])->all();
    }

    /**
     * GET /api/negocio?id=1  (o /api/negocios/1 con urlManager)
     * Devuelve el detalle de un negocio junto con sus servicios y etiquetas.
     */
    public function actionNegocio($id)
    {
        $negocio = Negocio::find()
            ->with(['servicios', 'etiquetas', 'sector'])
            ->where(['id_negocio' => (int)$id, 'activo' => 1])
            ->asArray()
            ->one();

        if ($negocio === null) {
            throw new NotFoundHttpException("Negocio con ID {$id} no encontrado.");
        }

        return $negocio;
    }

    /**
     * GET /api/servicios?id_negocio=1
     * Lista los servicios activos de un negocio concreto.
     */
    public function actionServicios($id_negocio)
    {
        return Servicio::find()
            ->where([
                'id_negocio' => (int)$id_negocio,
                'activo' => 1,
            ])
            ->orderBy(['nombre' => SORT_ASC])
            ->all();
    }

    /**
     * GET /api/sectores
     * Devuelve todos los sectores ordenados.
     */
    public function actionSectores()
    {
        return Sector::find()
            ->orderBy(['nombre' => SORT_ASC])
            ->all();
    }

    /**
     * GET /api/anuncios
     * Lista los anuncios visibles y vigentes en la fecha actual.
     */
    public function actionAnuncios()
    {
        $ahora = date('Y-m-d H:i:s');

        return Anuncio::find()
            ->where(['visible' => 1])
            ->andWhere(['<=', 'fecha_inicio', $ahora])
            ->andWhere(['>=', 'fecha_fin', $ahora])
            ->orderBy(['prioridad' => SORT_DESC])
            ->all();
    }

    /**
     * POST /api/crear-reserva
     * Crea una reserva recibiendo un JSON en el cuerpo de la petición.
     */
    public function actionCrearReserva()
    {
        $model = new Reserva();
        $datos = Yii::$app->request->bodyParams;

        // Cargar los datos JSON en el modelo (sin prefijo de formulario)
        $model->load($datos, '');

        // Generar código localizador único si no se envía
        if (empty($model->codigo_localizador)) {
            $model->codigo_localizador = strtoupper(substr(uniqid('RES'), 0, 12));
        }

        if ($model->save()) {
            Yii::$app->response->statusCode = 201; // Created
            return [
                'ok' => true,
                'mensaje' => 'Reserva creada correctamente.',
                'data' => $model,
            ];
        }

        // Si fallan las reglas de validación de Reserva.php
        Yii::$app->response->statusCode = 422; // Unprocessable Entity
        return [
            'ok' => false,
            'mensaje' => 'Error de validación.',
            'errores' => $model->errors,
        ];
    }
}