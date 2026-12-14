<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "reserva".
 *
 * @property int $id_reserva
 * @property string $codigo_localizador
 * @property int $id_usuario
 * @property int $id_negocio
 * @property int $id_servicio
 * @property int|null $id_recurso
 * @property string $fecha_hora_inicio
 * @property string $fecha_hora_fin
 * @property int $num_plazas
 * @property string $idioma_cliente
 * @property string|null $notas_cliente
 * @property int $estado 0:Pendiente, 1:Confirmada, 2:Completada, 3:Cancelada_Usuario, 4:Cancelada_Negocio, 5:No_Show
 * @property string|null $fecha_cancelacion
 * @property string|null $motivo_cancelacion
 * @property int $recordatorio_enviado
 * @property int $registro_usuario
 *
 * @property Comentario[] $comentarios
 * @property Incidencia[] $incidencias
 * @property Negocio $negocio
 * @property Pago[] $pagos
 * @property Recurso|null $recurso
 * @property Usuario $registroUsuario
 * @property Servicio $servicio
 * @property Usuario $usuario
 */
class Reserva extends \yii\db\ActiveRecord
{

    const ESTADO_PENDIENTE = 0;
    const ESTADO_CONFIRMADA = 1;
    const ESTADO_COMPLETADA = 2;
    const ESTADO_CANCELADA_USUARIO = 3;
    const ESTADO_CANCELADA_NEGOCIO = 4;
    const ESTADO_NO_SHOW = 5;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'reserva';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_recurso', 'notas_cliente', 'motivo_cancelacion'], 'default', 'value' => null],
            [['num_plazas'], 'default', 'value' => 1],
            [['idioma_cliente'], 'default', 'value' => 'es'],
            [['recordatorio_enviado'], 'default', 'value' => 0],
            [['estado'], 'default', 'value' => self::ESTADO_PENDIENTE],
            [['codigo_localizador', 'id_usuario', 'id_negocio', 'id_servicio', 'fecha_hora_inicio', 'fecha_hora_fin', 'registro_usuario'], 'required'],
            [['id_usuario', 'id_negocio', 'id_servicio', 'id_recurso', 'estado', 'registro_usuario'], 'integer'],
            [['num_plazas'], 'integer', 'min' => 1,
                'tooSmall' => Yii::t('app', 'El número de plazas debe ser al menos 1.')],
            [['recordatorio_enviado'], 'boolean'],
            [['fecha_hora_inicio', 'fecha_hora_fin'], 'date',
                'format' => 'php:Y-m-d H:i:s',
                'message' => Yii::t('app', 'La fecha debe tener el formato AAAA-MM-DD HH:MM:SS.')],
            [['fecha_hora_fin'], 'compare',
                'compareAttribute' => 'fecha_hora_inicio',
                'operator' => '>',
                'when' => function ($model) {
                    return !empty($model->fecha_hora_inicio) && !empty($model->fecha_hora_fin);
                },
                'message' => Yii::t('app', 'La fecha de fin debe ser posterior a la fecha de inicio.')],
            [['notas_cliente'], 'string'],
            [['codigo_localizador'], 'string', 'max' => 20],
            [['idioma_cliente'], 'string', 'max' => 10],
            [['motivo_cancelacion'], 'string', 'max' => 255],
            ['estado', 'in', 'range' => array_keys(self::optsEstado())],
            [['codigo_localizador'], 'unique'],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            [['id_recurso'], 'exist', 'skipOnError' => true, 'targetClass' => Recurso::class,
                'targetAttribute' => [
                    'id_recurso' => 'id_recurso',
                    'id_negocio' => 'id_negocio',
                ],
                'message' => Yii::t('app', 'El recurso no pertenece al negocio indicado.')],
            [['registro_usuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['registro_usuario' => 'id_usuario']],
            [['id_servicio'], 'exist', 'skipOnError' => true, 'targetClass' => Servicio::class,
                'targetAttribute' => [
                    'id_servicio' => 'id_servicio',
                    'id_negocio' => 'id_negocio',
                ],
                'message' => Yii::t('app', 'El servicio no pertenece al negocio indicado.')],
            [['id_recurso'], 'validateRecursoServicio',
                'when' => function ($model) {
                    return $model->id_recurso !== null && $model->id_servicio !== null;
                }],
            [['id_usuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['id_usuario' => 'id_usuario']],
        ];
    }

    public function validateRecursoServicio($attribute)
    {
        $asociacionExiste = (new \yii\db\Query())
            ->from('recurso_servicio')
            ->where([
                'id_recurso' => $this->id_recurso,
                'id_servicio' => $this->id_servicio,
            ])
            ->exists();

        if (!$asociacionExiste) {
            $this->addError(
                $attribute,
                Yii::t('app', 'El recurso no está asociado al servicio seleccionado.')
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_reserva' => Yii::t('app', 'Id Reserva'),
            'codigo_localizador' => Yii::t('app', 'Codigo Localizador'),
            'id_usuario' => Yii::t('app', 'Id Usuario'),
            'id_negocio' => Yii::t('app', 'Id Negocio'),
            'id_servicio' => Yii::t('app', 'Id Servicio'),
            'id_recurso' => Yii::t('app', 'Id Recurso'),
            'fecha_hora_inicio' => Yii::t('app', 'Fecha Hora Inicio'),
            'fecha_hora_fin' => Yii::t('app', 'Fecha Hora Fin'),
            'num_plazas' => Yii::t('app', 'Num Plazas'),
            'idioma_cliente' => Yii::t('app', 'Idioma Cliente'),
            'notas_cliente' => Yii::t('app', 'Notas Cliente'),
            'estado' => Yii::t('app', 'Estado'),
            'fecha_cancelacion' => Yii::t('app', 'Fecha Cancelacion'),
            'motivo_cancelacion' => Yii::t('app', 'Motivo Cancelacion'),
            'recordatorio_enviado' => Yii::t('app', 'Recordatorio Enviado'),
            'registro_usuario' => Yii::t('app', 'Registro Usuario'),
        ];
    }

    /**
     * Gets query for [[Comentarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getComentarios()
    {
        return $this->hasMany(Comentario::class, ['id_reserva' => 'id_reserva']);
    }

    /**
     * Gets query for [[Incidencias]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIncidencias()
    {
        return $this->hasMany(Incidencia::class, ['id_reserva' => 'id_reserva']);
    }

    /**
     * Gets query for [[Negocio]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getNegocio()
    {
        return $this->hasOne(Negocio::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Pagos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPagos()
    {
        return $this->hasMany(Pago::class, ['id_reserva' => 'id_reserva']);
    }

    /**
     * Gets query for [[Recurso]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRecurso()
    {
        return $this->hasOne(Recurso::class, ['id_recurso' => 'id_recurso']);
    }

    /**
     * Gets query for [[RegistroUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRegistroUsuario()
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'registro_usuario']);
    }

    /**
     * Gets query for [[Servicio]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getServicio()
    {
        return $this->hasOne(Servicio::class, ['id_servicio' => 'id_servicio']);
    }

    /**
     * Gets query for [[Usuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'id_usuario']);
    }

    /**
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_PENDIENTE => Yii::t('app', 'Pendiente'),
            self::ESTADO_CONFIRMADA => Yii::t('app', 'Confirmada'),
            self::ESTADO_COMPLETADA => Yii::t('app', 'Completada'),
            self::ESTADO_CANCELADA_USUARIO => Yii::t('app', 'Cancelada por usuario'),
            self::ESTADO_CANCELADA_NEGOCIO => Yii::t('app', 'Cancelada por negocio'),
            self::ESTADO_NO_SHOW => Yii::t('app', 'No presentado'),
        ];
    }

    /**
     * @return string
     */
    public function displayEstado()
    {
        $estados = self::optsEstado();

        return isset($estados[$this->estado])
            ? $estados[$this->estado]
            : Yii::t('app', 'Estado desconocido');
    }

    /**
     * @return bool
     */
    public function isEstadoPendiente()
    {
        return (int)$this->estado === self::ESTADO_PENDIENTE;
    }

    public function setEstadoToPendiente()
    {
        $this->estado = self::ESTADO_PENDIENTE;
    }

    /**
     * @return bool
     */
    public function isEstadoConfirmada()
    {
        return (int)$this->estado === self::ESTADO_CONFIRMADA;
    }

    public function setEstadoToConfirmada()
    {
        $this->estado = self::ESTADO_CONFIRMADA;
    }

    /**
     * @return bool
     */
    public function isEstadoCompletada()
    {
        return (int)$this->estado === self::ESTADO_COMPLETADA;
    }

    public function setEstadoToCompletada()
    {
        $this->estado = self::ESTADO_COMPLETADA;
    }

    /**
     * @return bool
     */
    public function isEstadoCanceladaUsuario()
    {
        return (int)$this->estado === self::ESTADO_CANCELADA_USUARIO;
    }

    public function setEstadoToCanceladaUsuario()
    {
        $this->estado = self::ESTADO_CANCELADA_USUARIO;
    }

    /**
     * @return bool
     */
    public function isEstadoCanceladaNegocio()
    {
        return (int)$this->estado === self::ESTADO_CANCELADA_NEGOCIO;
    }

    public function setEstadoToCanceladaNegocio()
    {
        $this->estado = self::ESTADO_CANCELADA_NEGOCIO;
    }

    /**
     * @return bool
     */
    public function isEstadoNoShow()
    {
        return (int)$this->estado === self::ESTADO_NO_SHOW;
    }

    public function setEstadoToNoShow()
    {
        $this->estado = self::ESTADO_NO_SHOW;
    }

}
