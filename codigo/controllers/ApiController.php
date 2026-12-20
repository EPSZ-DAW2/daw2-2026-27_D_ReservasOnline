<?php

namespace app\controllers;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\filters\ContentNegotiator;
use yii\filters\Cors;
use yii\filters\VerbFilter;
use yii\filters\auth\HttpBasicAuth;
use app\models\Usuario;
use app\models\Reserva;
use app\models\AsistenteEvento;
use app\models\ListaEspera;
use app\models\Seguimiento;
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

        $behaviors['authenticator'] = [
            'class' => HttpBasicAuth::class,
            'only' => [
                'disponibilidad',
                'crear-reserva',
                'mis-reservas',
                'cancelar-reserva',
                'inscribirse-evento',
                'mis-entradas',
                'crear-comentario',
                'crear-lista-espera',
                'crear-seguimiento',
                'eliminar-seguimiento',
            ],
            'auth' => function ($username, $password) {
                $usuario = Usuario::findByUsername($username);
                if ($usuario && $usuario->validatePassword($password)) {
                    return $usuario;
                }
                return null;
            },
        ];

        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => [
                // Ámbito 1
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
                // Ámbito 2
                'disponibilidad' => ['GET'],
                'crear-reserva' => ['POST'],
                'mis-reservas' => ['GET'],
                'cancelar-reserva' => ['POST'],
                'inscribirse-evento' => ['POST'],
                'mis-entradas' => ['GET'],
                'crear-comentario' => ['POST'],
                'crear-lista-espera' => ['POST'],
                'crear-seguimiento' => ['POST'],
                'eliminar-seguimiento' => ['DELETE'],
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
    
    /**
     * GET /api/negocios/{id_negocio}/disponibilidad?fecha=2026-12-22&id_servicio=1
     * Calcula las franjas libres cruzando excepciones, horario semanal, recursos y reservas.
     */
    public function actionDisponibilidad($id_negocio, $fecha, $id_servicio)
    {
        $idNegocio = (int) $id_negocio;
        $idServicio = (int) $id_servicio;
        $this->validarNegocioActivo($idNegocio);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new BadRequestHttpException('El parámetro fecha debe tener formato YYYY-MM-DD.');
        }

        $servicio = Servicio::find()
            ->where(['id_servicio' => $idServicio, 'id_negocio' => $idNegocio, 'activo' => 1])
            ->one();

        if ($servicio === null) {
            throw new NotFoundHttpException("Servicio {$idServicio} no encontrado para este negocio.");
        }

        // 1. Comprobar excepciones de calendario
        $excepcion = ExcepcionCalendario::find()
            ->where(['id_negocio' => $idNegocio, 'fecha' => $fecha])
            ->one();

        $tramos = [];
        if ($excepcion !== null) {
            if ((int) $excepcion->cerrado === 1) {
                return [
                    'fecha' => $fecha,
                    'disponible' => false,
                    'motivo' => $excepcion->motivo ?: 'Cerrado por excepción de calendario.',
                    'franjas' => [],
                ];
            }
            $tramos[] = [
                'apertura' => $excepcion->hora_apertura_especial,
                'cierre' => $excepcion->hora_cierre_especial,
            ];
        } else {
            $diaSemana = (int) date('N', strtotime($fecha));
            $horarios = HorarioSemanal::find()
                ->where(['id_negocio' => $idNegocio, 'dia_semana' => $diaSemana])
                ->orderBy(['hora_apertura' => SORT_ASC])
                ->all();

            foreach ($horarios as $h) {
                $tramos[] = ['apertura' => $h->hora_apertura, 'cierre' => $h->hora_cierre];
            }
        }

        if (empty($tramos)) {
            return [
                'fecha' => $fecha,
                'disponible' => false,
                'motivo' => 'El negocio no tiene horario de apertura para ese día.',
                'franjas' => [],
            ];
        }

        // 2. Recursos activos del negocio que ofrecen este servicio
        $recursos = Recurso::find()
            ->joinWith('servicios s')
            ->where([
                'recurso.id_negocio' => $idNegocio,
                'recurso.activo' => 1,
                's.id_servicio' => $idServicio,
            ])
            ->all();

        // 3. Reservas activas (Pendiente=0 o Confirmada=1) en esa fecha
        $reservas = Reserva::find()
            ->where(['id_negocio' => $idNegocio])
            ->andWhere(['in', 'estado', [0, 1]])
            ->andWhere(['>=', 'fecha_hora_inicio', "{$fecha} 00:00:00"])
            ->andWhere(['<=', 'fecha_hora_inicio', "{$fecha} 23:59:59"])
            ->all();

        $duracionSeg = (int) $servicio->duracion_minutos * 60;
        $franjas = [];

        foreach ($tramos as $tramo) {
            $inicio = strtotime("{$fecha} {$tramo['apertura']}");
            $cierre = strtotime("{$fecha} {$tramo['cierre']}");

            for ($slotInicio = $inicio; ($slotInicio + $duracionSeg) <= $cierre; $slotInicio += $duracionSeg) {
                $slotFin = $slotInicio + $duracionSeg;
                $recursosLibres = [];

                foreach ($recursos as $recurso) {
                    $ocupado = false;
                    foreach ($reservas as $res) {
                        if ((int) $res->id_recurso === (int) $recurso->id_recurso) {
                            $resIni = strtotime($res->fecha_hora_inicio);
                            $resFin = strtotime($res->fecha_hora_fin);
                            if ($slotInicio < $resFin && $slotFin > $resIni) {
                                $ocupado = true;
                                break;
                            }
                        }
                    }
                    if (!$ocupado) {
                        $recursosLibres[] = [
                            'id_recurso' => (int) $recurso->id_recurso,
                            'nombre' => $recurso->nombre,
                            'capacidad' => (int) $recurso->capacidad,
                        ];
                    }
                }

                if (!empty($recursosLibres)) {
                    $franjas[] = [
                        'hora_inicio' => date('H:i', $slotInicio),
                        'hora_fin' => date('H:i', $slotFin),
                        'recursos_disponibles' => $recursosLibres,
                    ];
                }
            }
        }

        return [
            'fecha' => $fecha,
            'id_servicio' => $idServicio,
            'duracion_minutos' => (int) $servicio->duracion_minutos,
            'disponible' => !empty($franjas),
            'franjas' => $franjas,
        ];
    }

    /**
     * POST /api/reservas
     * Body JSON: { "id_negocio": 1, "id_servicio": 1, "id_recurso": 1, "fecha_hora_inicio": "2026-12-26 14:00:00", "num_plazas": 2, "notas_cliente": "..." }
     */
    public function actionCrearReserva()
    {
        $body = Yii::$app->request->getBodyParams();
        $idNegocio = (int) ($body['id_negocio'] ?? 0);
        $idServicio = (int) ($body['id_servicio'] ?? 0);
        $idRecurso = isset($body['id_recurso']) ? (int) $body['id_recurso'] : null;
        $inicioStr = $body['fecha_hora_inicio'] ?? null;

        if (!$idNegocio || !$idServicio || !$inicioStr) {
            throw new BadRequestHttpException('Faltan campos obligatorios: id_negocio, id_servicio y fecha_hora_inicio.');
        }

        $this->validarNegocioActivo($idNegocio);

        $servicio = Servicio::find()
            ->where(['id_servicio' => $idServicio, 'id_negocio' => $idNegocio, 'activo' => 1])
            ->one();

        if ($servicio === null) {
            throw new NotFoundHttpException("Servicio {$idServicio} no encontrado.");
        }

        $tsInicio = strtotime($inicioStr);
        if ($tsInicio === false) {
            throw new BadRequestHttpException('Formato de fecha_hora_inicio no válido (usa YYYY-MM-DD HH:MM:SS).');
        }

        $fechaInicio = date('Y-m-d H:i:s', $tsInicio);
        $fechaFin = date('Y-m-d H:i:s', $tsInicio + ((int) $servicio->duracion_minutos * 60));

        // Comprobar solapamiento si se especifica recurso
        if ($idRecurso !== null) {
            $solapada = Reserva::find()
                ->where(['id_negocio' => $idNegocio, 'id_recurso' => $idRecurso])
                ->andWhere(['in', 'estado', [0, 1]])
                ->andWhere(['<', 'fecha_hora_inicio', $fechaFin])
                ->andWhere(['>', 'fecha_hora_fin', $fechaInicio])
                ->exists();

            if ($solapada) {
                throw new ConflictHttpException('El recurso seleccionado ya está ocupado en esa franja horaria.');
            }
        }

        $reserva = new Reserva();
        $reserva->codigo_localizador = 'RES-' . strtoupper(Yii::$app->security->generateRandomString(8));
        $reserva->id_usuario = Yii::$app->user->id;
        $reserva->registro_usuario = Yii::$app->user->id;
        $reserva->id_negocio = $idNegocio;
        $reserva->id_servicio = $idServicio;
        $reserva->id_recurso = $idRecurso;
        $reserva->fecha_hora_inicio = $fechaInicio;
        $reserva->fecha_hora_fin = $fechaFin;
        $reserva->num_plazas = max(1, (int) ($body['num_plazas'] ?? 1));
        $reserva->idioma_cliente = $body['idioma_cliente'] ?? 'es';
        $reserva->notas_cliente = $body['notas_cliente'] ?? null;
        $reserva->estado = (int) $servicio->requiere_fianza === 1 ? 0 : 1; // 0:Pendiente, 1:Confirmada
        $reserva->recordatorio_enviado = 0;

        if (!$reserva->save()) {
            Yii::$app->response->statusCode = 422;
            return ['errores' => $reserva->getErrors()];
        }

        Yii::$app->response->statusCode = 201;
        return $reserva->toArray();
    }

    /**
     * GET /api/mis-reservas?estado=1
     * Lista las reservas del usuario autenticado.
     */
    public function actionMisReservas($estado = null)
    {
        $query = Reserva::find()
            ->with(['negocio', 'servicio', 'recurso'])
            ->where(['id_usuario' => Yii::$app->user->id]);

        if ($estado !== null && $estado !== '') {
            $query->andWhere(['estado' => (int) $estado]);
        }

        return $query->orderBy(['fecha_hora_inicio' => SORT_DESC])->asArray()->all();
    }

    /**
     * POST /api/reservas/{id}/cancelar
     * Body JSON opcional: { "motivo_cancelacion": "No puedo asistir" }
     */
    public function actionCancelarReserva($id)
    {
        $reserva = Reserva::find()
            ->with('negocio')
            ->where(['id_reserva' => (int) $id, 'id_usuario' => Yii::$app->user->id])
            ->one();

        if ($reserva === null) {
            throw new NotFoundHttpException("Reserva {$id} no encontrada.");
        }

        if (!in_array((int) $reserva->estado, [0, 1], true)) {
            throw new BadRequestHttpException('Solo se pueden cancelar reservas pendientes o confirmadas.');
        }

        $margenHoras = (int) ($reserva->negocio->margen_cancelacion ?? 24);
        $horasRestantes = (strtotime($reserva->fecha_hora_inicio) - time()) / 3600;

        if ($horasRestantes < $margenHoras) {
            throw new BadRequestHttpException(
                "No se puede cancelar: el negocio exige al menos {$margenHoras} horas de antelación."
            );
        }

        $body = Yii::$app->request->getBodyParams();
        $reserva->estado = 3; // 3: Cancelada_Usuario
        $reserva->fecha_cancelacion = date('Y-m-d H:i:s');
        $reserva->motivo_cancelacion = $body['motivo_cancelacion'] ?? 'Cancelada por el usuario vía API';

        if (!$reserva->save()) {
            Yii::$app->response->statusCode = 422;
            return ['errores' => $reserva->getErrors()];
        }

        return [
            'mensaje' => 'Reserva cancelada correctamente.',
            'reserva' => $reserva->toArray(),
        ];
    }

    /**
     * POST /api/eventos/{id}/inscribirse
     * Body JSON opcional: { "num_entradas": 2 }
     */
    public function actionInscribirseEvento($id)
    {
        $evento = Evento::find()
            ->where(['id_evento' => (int) $id, 'activo' => Evento::ACTIVO])
            ->one();

        if ($evento === null) {
            throw new NotFoundHttpException("Evento {$id} no encontrado.");
        }

        $body = Yii::$app->request->getBodyParams();
        $numEntradas = max(1, (int) ($body['num_entradas'] ?? 1));

        if ($evento->getPlazasDisponibles() < $numEntradas) {
            throw new ConflictHttpException('No hay suficientes plazas disponibles para este evento.');
        }

        $asistente = new AsistenteEvento();
        $asistente->id_evento = $evento->id_evento;
        $asistente->id_usuario = Yii::$app->user->id;
        $asistente->num_entradas = $numEntradas;
        $asistente->codigo_entrada_qr = 'QR-EVT' . $evento->id_evento . '-U' . Yii::$app->user->id . '-' . strtoupper(Yii::$app->security->generateRandomString(6));
        $asistente->asistencia_confirmada = 0;

        if (!$asistente->save()) {
            Yii::$app->response->statusCode = 422;
            return ['errores' => $asistente->getErrors()];
        }

        Yii::$app->response->statusCode = 201;
        return $asistente->toArray();
    }

    /**
     * GET /api/mis-entradas
     * Devuelve las inscripciones a eventos del usuario autenticado con su código QR.
     */
    public function actionMisEntradas()
    {
        return AsistenteEvento::find()
            ->with('evento')
            ->where(['id_usuario' => Yii::$app->user->id])
            ->orderBy(['fecha_inscripcion' => SORT_DESC])
            ->asArray()
            ->all();
    }

    /**
     * POST /api/negocios/{id_negocio}/comentarios
     * Body JSON: { "puntuacion": 5, "texto": "Genial", "id_reserva": 1, "id_comentario_padre": null }
     */
    public function actionCrearComentario($id_negocio)
    {
        $idNegocio = (int) $id_negocio;
        $this->validarNegocioActivo($idNegocio);

        $body = Yii::$app->request->getBodyParams();
        $texto = trim((string) ($body['texto'] ?? ''));
        $idPadre = !empty($body['id_comentario_padre']) ? (int) $body['id_comentario_padre'] : null;

        if ($texto === '') {
            throw new BadRequestHttpException('El texto del comentario es obligatorio.');
        }

        $comentario = new Comentario();
        $comentario->id_negocio = $idNegocio;
        $comentario->id_usuario = Yii::$app->user->id;
        $comentario->id_reserva = !empty($body['id_reserva']) ? (int) $body['id_reserva'] : null;
        $comentario->id_comentario_padre = $idPadre;
        $comentario->puntuacion = $idPadre === null ? (isset($body['puntuacion']) ? (int) $body['puntuacion'] : null) : null;
        $comentario->texto = $texto;
        $comentario->num_denuncias = 0;
        $comentario->bloqueado = 0;

        if ($idPadre === null && ($comentario->puntuacion < 1 || $comentario->puntuacion > 5)) {
            throw new BadRequestHttpException('La puntuación debe estar entre 1 y 5.');
        }

        if (!$comentario->save()) {
            Yii::$app->response->statusCode = 422;
            return ['errores' => $comentario->getErrors()];
        }

        Yii::$app->response->statusCode = 201;
        return $comentario->toArray();
    }

    /**
     * POST /api/lista-espera
     * Body JSON: { "id_negocio": 1, "id_servicio": 2, "fecha_deseada": "2026-12-27", "franja_horaria": "21:00-22:30", "num_plazas": 2 }
     */
    public function actionCrearListaEspera()
    {
        $body = Yii::$app->request->getBodyParams();
        $idNegocio = (int) ($body['id_negocio'] ?? 0);
        $idServicio = (int) ($body['id_servicio'] ?? 0);
        $fecha = $body['fecha_deseada'] ?? null;

        if (!$idNegocio || !$idServicio || !$fecha) {
            throw new BadRequestHttpException('Faltan campos obligatorios: id_negocio, id_servicio y fecha_deseada.');
        }

        $this->validarNegocioActivo($idNegocio);

        $espera = new ListaEspera();
        $espera->id_usuario = Yii::$app->user->id;
        $espera->id_negocio = $idNegocio;
        $espera->id_servicio = $idServicio;
        $espera->fecha_deseada = $fecha;
        $espera->franja_horaria = $body['franja_horaria'] ?? null;
        $espera->num_plazas = max(1, (int) ($body['num_plazas'] ?? 1));
        $espera->estado = 'activa';

        if (!$espera->save()) {
            Yii::$app->response->statusCode = 422;
            return ['errores' => $espera->getErrors()];
        }

        Yii::$app->response->statusCode = 201;
        return $espera->toArray();
    }

    /**
     * POST /api/seguimientos
     * Body JSON: { "id_negocio": 1 } o { "id_sector": 2 } o { "id_evento": 1 }
     */
    public function actionCrearSeguimiento()
    {
        $body = Yii::$app->request->getBodyParams();
        $idNegocio = !empty($body['id_negocio']) ? (int) $body['id_negocio'] : null;
        $idSector = !empty($body['id_sector']) ? (int) $body['id_sector'] : null;
        $idEvento = !empty($body['id_evento']) ? (int) $body['id_evento'] : null;

        if ($idNegocio === null && $idSector === null && $idEvento === null) {
            throw new BadRequestHttpException('Debes indicar id_negocio, id_sector o id_evento.');
        }

        $existente = Seguimiento::find()
            ->where([
                'id_usuario' => Yii::$app->user->id,
                'id_negocio' => $idNegocio,
                'id_sector' => $idSector,
                'id_evento' => $idEvento,
            ])
            ->one();

        if ($existente !== null) {
            return $existente->toArray();
        }

        $seguimiento = new Seguimiento();
        $seguimiento->id_usuario = Yii::$app->user->id;
        $seguimiento->id_negocio = $idNegocio;
        $seguimiento->id_sector = $idSector;
        $seguimiento->id_evento = $idEvento;

        if (!$seguimiento->save()) {
            Yii::$app->response->statusCode = 422;
            return ['errores' => $seguimiento->getErrors()];
        }

        Yii::$app->response->statusCode = 201;
        return $seguimiento->toArray();
    }

    /**
     * DELETE /api/seguimientos/{id}
     */
    public function actionEliminarSeguimiento($id)
    {
        $seguimiento = Seguimiento::find()
            ->where(['id_seguimiento' => (int) $id, 'id_usuario' => Yii::$app->user->id])
            ->one();

        if ($seguimiento === null) {
            throw new NotFoundHttpException("Seguimiento {$id} no encontrado.");
        }

        $seguimiento->delete();
        return ['mensaje' => 'Seguimiento eliminado correctamente.'];
    }
}