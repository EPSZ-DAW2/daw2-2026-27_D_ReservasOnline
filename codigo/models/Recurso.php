<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "recurso".
 *
 * @property int $id_recurso
 * @property int $id_negocio
 * @property string $nombre Ej: Mesa 4 Terraza, Estilista Laura, Aula 2
 * @property string $tipo
 * @property int $capacidad Aforo máximo simultáneo de este recurso
 * @property string|null $descripcion
 * @property int $activo
 *
 * @property HorarioSemanal[] $horarioSemanals
 * @property Negocio $negocio
 * @property RecursoServicio[] $recursoServicios
 * @property Reserva[] $reservas
 * @property Servicio[] $servicios
 */
class Recurso extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const TIPO_MESA = 'mesa';
    const TIPO_PROFESIONAL = 'profesional';
    const TIPO_AULA = 'aula';
    const TIPO_SALA = 'sala';
    const TIPO_EQUIPAMIENTO = 'equipamiento';

    public $servicios_ids = [];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'recurso';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descripcion'], 'default', 'value' => null],
            [['activo'], 'default', 'value' => 1],
            [['id_negocio', 'nombre', 'tipo'], 'required'],
            [['id_negocio'], 'integer'],
            [['capacidad', 'activo'], 'default', 'value' => 1],
            [['capacidad'], 'integer', 'min' => 1],
            [['activo'], 'boolean'],
            [['tipo'], 'string'],
            [['nombre'], 'string', 'max' => 120],
            [['descripcion'], 'string', 'max' => 255],
            ['tipo', 'in', 'range' => array_keys(self::optsTipo())],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            ['servicios_ids', 'each', 'rule' => ['integer']],
        ];
    }

    public function afterFind()
    {
        parent::afterFind();
        $this->servicios_ids = $this->getServicios()->select('id_servicio')->column();
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($this->servicios_ids === null) {
            return;
        }

        // Al desmarcar todos los checkboxes, Yii2 envía '' en lugar de []
        $rawIds = is_array($this->servicios_ids) ? $this->servicios_ids : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), static function ($id) {
            return $id > 0;
        })));

        // Asegurar que los servicios pertenecen al mismo negocio que el recurso
        $serviciosValidos = empty($ids)
            ? []
            : Servicio::find()
                ->where([
                    'id_servicio' => $ids,
                    'id_negocio' => $this->id_negocio,
                ])
                ->all();

        $idsValidos = array_map(static function ($servicio) {
            return (int) $servicio->id_servicio;
        }, $serviciosValidos);

        if (!$insert) {
            $idsActuales = array_map('intval', $this->getServicios()->select('servicio.id_servicio')->column());

            $ordenActuales = $idsActuales;
            $ordenValidos = $idsValidos;
            sort($ordenActuales);
            sort($ordenValidos);

            if ($ordenActuales === $ordenValidos) {
                return;
            }

            $this->unlinkAll('servicios', true);
        }

        foreach ($serviciosValidos as $servicio) {
            $this->link('servicios', $servicio);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_recurso' => Yii::t('app', 'Id Recurso'),
            'id_negocio' => Yii::t('app', 'Negocio'),
            'nombre' => Yii::t('app', 'Nombre'),
            'tipo' => Yii::t('app', 'Tipo'),
            'capacidad' => Yii::t('app', 'Capacidad'),
            'descripcion' => Yii::t('app', 'Descripción'),
            'activo' => Yii::t('app', 'Activo'),
        ];
    }

    /**
     * Gets query for [[HorarioSemanals]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getHorarioSemanals()
    {
        return $this->hasMany(HorarioSemanal::class, ['id_recurso' => 'id_recurso']);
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
     * Gets query for [[Reservas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getReservas()
    {
        return $this->hasMany(Reserva::class, ['id_recurso' => 'id_recurso']);
    }

    /**
     * Gets query for [[Servicios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getServicios()
    {
        return $this->hasMany(Servicio::class, ['id_servicio' => 'id_servicio'])->viaTable('recurso_servicio', ['id_recurso' => 'id_recurso']);
    }


    /**
     * column tipo ENUM value labels
     * @return string[]
     */
    public static function optsTipo()
    {
        return [
            self::TIPO_MESA => Yii::t('app', 'Mesa'),
            self::TIPO_PROFESIONAL => Yii::t('app', 'Profesional'),
            self::TIPO_AULA => Yii::t('app', 'Aula'),
            self::TIPO_SALA => Yii::t('app', 'Sala'),
            self::TIPO_EQUIPAMIENTO => Yii::t('app', 'Equipamiento'),
        ];
    }

    /**
     * @return string
     */
    public function displayTipo()
    {
        return self::optsTipo()[$this->tipo];
    }

    /**
     * @return bool
     */
    public function isTipoMesa()
    {
        return $this->tipo === self::TIPO_MESA;
    }

    public function setTipoToMesa()
    {
        $this->tipo = self::TIPO_MESA;
    }

    /**
     * @return bool
     */
    public function isTipoProfesional()
    {
        return $this->tipo === self::TIPO_PROFESIONAL;
    }

    public function setTipoToProfesional()
    {
        $this->tipo = self::TIPO_PROFESIONAL;
    }

    /**
     * @return bool
     */
    public function isTipoAula()
    {
        return $this->tipo === self::TIPO_AULA;
    }

    public function setTipoToAula()
    {
        $this->tipo = self::TIPO_AULA;
    }

    /**
     * @return bool
     */
    public function isTipoSala()
    {
        return $this->tipo === self::TIPO_SALA;
    }

    public function setTipoToSala()
    {
        $this->tipo = self::TIPO_SALA;
    }

    /**
     * @return bool
     */
    public function isTipoEquipamiento()
    {
        return $this->tipo === self::TIPO_EQUIPAMIENTO;
    }

    public function setTipoToEquipamiento()
    {
        $this->tipo = self::TIPO_EQUIPAMIENTO;
    }
}
