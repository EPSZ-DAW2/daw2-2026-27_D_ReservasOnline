<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "lista_espera".
 *
 * @property int $id_lista_espera
 * @property int $id_usuario
 * @property int $id_negocio
 * @property int $id_servicio
 * @property string $fecha_deseada
 * @property string|null $franja_horaria
 * @property int $num_plazas
 * @property string $fecha_alta
 * @property string $estado
 *
 * @property Negocio $negocio
 * @property Servicio $servicio
 * @property Usuario $usuario
 */
class ListaEspera extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const ESTADO_ACTIVA = 'activa';
    const ESTADO_NOTIFICADA = 'notificada';
    const ESTADO_CONVERTIDA = 'convertida';
    const ESTADO_EXPIRADA = 'expirada';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'lista_espera';
    }

    public const SCENARIO_ADMIN = 'admin';

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $todos = $scenarios[self::SCENARIO_DEFAULT];

        $scenarios[self::SCENARIO_ADMIN] = $todos;

        $protegidos = ['id_usuario', 'estado'];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(
            fn($attr) => in_array($attr, $protegidos, true) ? "!$attr" : $attr,
            $todos
        );

        return $scenarios;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_usuario', 'id_negocio', 'id_servicio', 'num_plazas', 'fecha_deseada', 'franja_horaria', 'estado'],
                'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['franja_horaria'], 'default', 'value' => null],
            [['num_plazas'], 'default', 'value' => 1],
            [['estado'], 'default', 'value' => self::ESTADO_ACTIVA],

            [['id_usuario', 'id_negocio', 'id_servicio', 'fecha_deseada'], 'required'],
            [['id_usuario', 'id_negocio', 'id_servicio'], 'integer'],
            [['num_plazas'], 'integer', 'min' => 1,
                'tooSmall' => Yii::t('app', 'El número de plazas debe ser al menos 1.')],
            [['fecha_deseada'], 'date', 'format' => 'php:Y-m-d'],
            [['fecha_deseada'], 'validateFechaDeseada',
                'skipOnError' => true,
                'when' => fn($model) => $model->getIsNewRecord() || $model->isAttributeChanged('fecha_deseada')],
            [['franja_horaria'], 'string', 'max' => 50],
            ['estado', 'in', 'range' => array_keys(self::optsEstado()), 'strict' => true],

            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            [['id_servicio'], 'exist', 'skipOnError' => true,
                'when' => fn($model) => !$model->hasErrors('id_negocio'),
                'targetClass' => Servicio::class,
                'targetAttribute' => ['id_servicio' => 'id_servicio', 'id_negocio' => 'id_negocio'],
                'message' => Yii::t('app', 'El servicio no pertenece al negocio indicado.')],
            [['id_usuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['id_usuario' => 'id_usuario']],
        ];
    }

    public function validateFechaDeseada($attribute): void
    {
        if ($this->$attribute < date('Y-m-d')) {
            $this->addError($attribute, Yii::t('app', 'La fecha deseada debe ser hoy o posterior.'));
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_lista_espera' => Yii::t('app', 'Id Lista Espera'),
            'id_usuario' => Yii::t('app', 'Id Usuario'),
            'id_negocio' => Yii::t('app', 'Id Negocio'),
            'id_servicio' => Yii::t('app', 'Id Servicio'),
            'fecha_deseada' => Yii::t('app', 'Fecha Deseada'),
            'franja_horaria' => Yii::t('app', 'Franja Horaria'),
            'num_plazas' => Yii::t('app', 'Num Plazas'),
            'fecha_alta' => Yii::t('app', 'Fecha Alta'),
            'estado' => Yii::t('app', 'Estado'),
        ];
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
     * column estado ENUM value labels
     * @return string[]
     */
    public static function optsEstado()
    {
        return [
            self::ESTADO_ACTIVA => Yii::t('app', 'activa'),
            self::ESTADO_NOTIFICADA => Yii::t('app', 'notificada'),
            self::ESTADO_CONVERTIDA => Yii::t('app', 'convertida'),
            self::ESTADO_EXPIRADA => Yii::t('app', 'expirada'),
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
    public function isEstadoActiva()
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }

    public function setEstadoToActiva()
    {
        $this->estado = self::ESTADO_ACTIVA;
    }

    /**
     * @return bool
     */
    public function isEstadoNotificada()
    {
        return $this->estado === self::ESTADO_NOTIFICADA;
    }

    public function setEstadoToNotificada()
    {
        $this->estado = self::ESTADO_NOTIFICADA;
    }

    /**
     * @return bool
     */
    public function isEstadoConvertida()
    {
        return $this->estado === self::ESTADO_CONVERTIDA;
    }

    public function setEstadoToConvertida()
    {
        $this->estado = self::ESTADO_CONVERTIDA;
    }

    /**
     * @return bool
     */
    public function isEstadoExpirada()
    {
        return $this->estado === self::ESTADO_EXPIRADA;
    }

    public function setEstadoToExpirada()
    {
        $this->estado = self::ESTADO_EXPIRADA;
    }
}
