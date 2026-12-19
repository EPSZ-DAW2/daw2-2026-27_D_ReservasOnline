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
use app\models\Recurso;
use app\models\HorarioSemanal;
use app\models\ExcepcionCalendario;
use app\models\Sector;
use app\models\Etiqueta;
use app\models\Evento;
use app\models\Anuncio;
use app\models\Comentario;

/**
 * API REST de catálogo público (solo lectura / GET).
 */
class ApiController extends Controller
{
    /**
     * Configura respuesta en JSON, CORS y restricción de verbos HTTP.
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        $behaviors['contentNegotiator'] = [
            'class' => ContentNegotiator::class,
            'formats' => [
                'application/json' => Response::FORMAT_JSON,
            ],
        ];

        $behaviors['corsFilter'] = [
            'class' => Cors::class,
        ];

        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => [
                'negocios' => ['GET'],
                'negocio' => ['GET'],
                'servicios' => ['GET'],
                'recursos' => ['GET'],
                'horarios' => ['GET'],
                'excepciones' => ['GET'],
                'sectores' => ['GET'],
                'etiquetas' => ['GET'],
                'eventos' => ['GET'],
                'evento' => ['GET'],
                'anuncios' => ['GET'],
                'comentarios' => ['GET'],
            ],
        ];

        return $behaviors;
    }

    /**
     * GET /api/negocios?ciudad=Zamora&id_sector=1&q=bar
     * Lista los negocios activos con filtros opcionales.
     */
    public function actionNegocios($ciudad = null, $id_sector = null, $q = null)
    {
        $query = Negocio::find()
            ->with(['sector', 'etiquetas'])
            ->where(['activo' => 1]);

        if (!empty($ciudad)) {
            $query->andWhere(['like', 'ciudad', $ciudad]);
        }

        if (!empty($id_sector)) {
            $query->andWhere(['id_sector' => (int) $id_sector]);
        }

        if (!empty($q)) {
            $query->andWhere([
                'or',
                ['like', 'nombre', $q],
                ['like', 'descripcion', $q],
            ]);
        }

        return $query->orderBy(['nombre' => SORT_ASC])->asArray()->all();
    }

    /**
     * GET /api/negocio?id=1
     * Devuelve la ficha completa de un negocio activo con sus relaciones públicas.
     */
    public function actionNegocio($id)
    {
        $negocio = Negocio::find()
            ->with([
                'sector',
                'etiquetas',
                'servicios' => fn($q) => $q->andWhere(['activo' => 1])->orderBy(['nombre' => SORT_ASC]),
                'recursos' => fn($q) => $q->andWhere(['activo' => 1])->orderBy(['nombre' => SORT_ASC]),
                'horarioSemanals' => fn($q) => $q->orderBy(['dia_semana' => SORT_ASC, 'hora_apertura' => SORT_ASC]),
            ])
            ->where(['id_negocio' => (int) $id, 'activo' => 1])
            ->asArray()
            ->one();

        if ($negocio === null) {
            throw new NotFoundHttpException("Negocio con ID {$id} no encontrado.");
        }

        return $negocio;
    }

    /**
     * GET /api/servicios?id_negocio=1
     * Lista los servicios activos de un negocio.
     */
    public function actionServicios($id_negocio)
    {
        $this->validarNegocioActivo((int) $id_negocio);

        return Servicio::find()
            ->where([
                'id_negocio' => (int) $id_negocio,
                'activo' => 1,
            ])
            ->orderBy(['nombre' => SORT_ASC])
            ->asArray()
            ->all();
    }

    /**
     * GET /api/recursos?id_negocio=1&tipo=mesa
     * Lista los recursos activos de un negocio con sus servicios asociados.
     */
    public function actionRecursos($id_negocio, $tipo = null)
    {
        $this->validarNegocioActivo((int) $id_negocio);

        $query = Recurso::find()
            ->with(['servicios' => fn($q) => $q->andWhere(['activo' => 1])])
            ->where([
                'id_negocio' => (int) $id_negocio,
                'activo' => 1,
            ]);

        if (!empty($tipo) && array_key_exists($tipo, Recurso::optsTipo())) {
            $query->andWhere(['tipo' => $tipo]);
        }

        return $query->orderBy(['nombre' => SORT_ASC])->asArray()->all();
    }

    /**
     * GET /api/horarios?id_negocio=1&id_recurso=2
     * Lista el horario semanal de un negocio (y opcionalmente filtrado por recurso).
     */
    public function actionHorarios($id_negocio, $id_recurso = null)
    {
        $this->validarNegocioActivo((int) $id_negocio);

        $query = HorarioSemanal::find()
            ->where(['id_negocio' => (int) $id_negocio]);

        if ($id_recurso !== null && $id_recurso !== '') {
            $query->andWhere(['id_recurso' => (int) $id_recurso]);
        }

        return $query
            ->orderBy(['dia_semana' => SORT_ASC, 'hora_apertura' => SORT_ASC])
            ->asArray()
            ->all();
    }

    /**
     * GET /api/excepciones?id_negocio=1&desde=2026-12-01
     * Lista las excepciones de calendario (festivos/horarios especiales) de un negocio.
     */
    public function actionExcepciones($id_negocio, $desde = null)
    {
        $this->validarNegocioActivo((int) $id_negocio);

        $fechaDesde = !empty($desde) ? $desde : date('Y-m-d');

        return ExcepcionCalendario::find()
            ->where(['id_negocio' => (int) $id_negocio])
            ->andWhere(['>=', 'fecha', $fechaDesde])
            ->orderBy(['fecha' => SORT_ASC])
            ->asArray()
            ->all();
    }

    /**
     * GET /api/sectores
     * Lista todos los sectores disponibles.
     */
    public function actionSectores()
    {
        return Sector::find()
            ->orderBy(['nombre' => SORT_ASC])
            ->asArray()
            ->all();
    }

    /**
     * GET /api/etiquetas?revisada=1
     * Lista las etiquetas (por defecto solo las revisadas).
     */
    public function actionEtiquetas($revisada = 1)
    {
        $query = Etiqueta::find();

        if ($revisada !== null && $revisada !== '') {
            $query->where(['revisada' => (int) $revisada]);
        }

        return $query->orderBy(['nombre' => SORT_ASC])->asArray()->all();
    }

    /**
     * GET /api/eventos?id_negocio=1
     * Lista los eventos activos con plazas disponibles calculadas.
     */
    public function actionEventos($id_negocio = null)
    {
        $query = Evento::find()
            ->where(['activo' => Evento::ACTIVO])
            ->orderBy(['fecha_inicio' => SORT_ASC]);

        if (!empty($id_negocio)) {
            $query->andWhere(['id_negocio' => (int) $id_negocio]);
        }

        $eventos = $query->all();
        $resultado = [];

        foreach ($eventos as $evento) {
            $fila = $evento->toArray();
            $fila['entradas_vendidas'] = $evento->getEntradasVendidas();
            $fila['plazas_disponibles'] = $evento->getPlazasDisponibles();
            $resultado[] = $fila;
        }

        return $resultado;
    }

    /**
     * GET /api/evento?id=1
     * Devuelve el detalle de un evento activo junto con sus plazas disponibles.
     */
    public function actionEvento($id)
    {
        $evento = Evento::find()
            ->with('negocio')
            ->where(['id_evento' => (int) $id, 'activo' => Evento::ACTIVO])
            ->one();

        if ($evento === null) {
            throw new NotFoundHttpException("Evento con ID {$id} no encontrado.");
        }

        $data = $evento->toArray();
        $data['negocio'] = $evento->negocio ? $evento->negocio->toArray() : null;
        $data['entradas_vendidas'] = $evento->getEntradasVendidas();
        $data['plazas_disponibles'] = $evento->getPlazasDisponibles();

        return $data;
    }

    /**
     * GET /api/anuncios
     * Lista los anuncios visibles y vigentes en el momento actual.
     */
    public function actionAnuncios()
    {
        $ahora = date('Y-m-d H:i:s');

        return Anuncio::find()
            ->where(['visible' => 1])
            ->andWhere(['<=', 'fecha_inicio', $ahora])
            ->andWhere(['>=', 'fecha_fin', $ahora])
            ->orderBy(['prioridad' => SORT_DESC])
            ->asArray()
            ->all();
    }

    /**
     * Comprueba que un negocio existe y está activo.
     */
    protected function validarNegocioActivo(int $idNegocio): void
    {
        $existe = Negocio::find()
            ->where(['id_negocio' => $idNegocio, 'activo' => 1])
            ->exists();

        if (!$existe) {
            throw new NotFoundHttpException("Negocio con ID {$idNegocio} no encontrado.");
        }
    }

    /**
     * GET /api/comentarios?id_negocio=1
     * (o /api/negocios/1/comentarios con urlManager)
     * Lista los comentarios raíz visibles de un negocio junto con sus respuestas visibles
     * y un resumen de puntuación media.
     */
    public function actionComentarios($id_negocio)
    {
        $this->validarNegocioActivo((int) $id_negocio);

        $comentarios = Comentario::findVisibles()
            ->select([
                'id_comentario',
                'id_negocio',
                'id_reserva',
                'id_usuario',
                'id_comentario_padre',
                'puntuacion',
                'texto',
                'fecha_creacion',
            ])
            ->with([
                'respuestas' => fn($q) => $q
                    ->select([
                        'id_comentario',
                        'id_negocio',
                        'id_usuario',
                        'id_comentario_padre',
                        'texto',
                        'fecha_creacion',
                    ])
                    ->andWhere(['bloqueado' => 0])
                    ->orderBy(['fecha_creacion' => SORT_ASC]),
            ])
            ->andWhere([
                'id_negocio' => (int) $id_negocio,
                'id_comentario_padre' => null,
            ])
            ->orderBy(['fecha_creacion' => SORT_DESC])
            ->asArray()
            ->all();

        $resumen = Comentario::findVisibles()
            ->andWhere([
                'id_negocio' => (int) $id_negocio,
                'id_comentario_padre' => null,
            ])
            ->select([
                'total' => 'COUNT(*)',
                'media_puntuacion' => 'ROUND(AVG(puntuacion), 2)',
            ])
            ->asArray()
            ->one();

        return [
            'resumen' => [
                'total' => (int) ($resumen['total'] ?? 0),
                'media_puntuacion' => $resumen['media_puntuacion'] !== null
                    ? (float) $resumen['media_puntuacion']
                    : null,
            ],
            'comentarios' => $comentarios,
        ];
    }
}