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

    public function transactions()
    {
        return [
            self::SCENARIO_DEFAULT => self::OP_ALL,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_negocio', 'nombre', 'tipo', 'capacidad', 'descripcion'],
                'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['descripcion'], 'default', 'value' => null],
            [['capacidad', 'activo'], 'default', 'value' => 1],

            [['id_negocio', 'nombre', 'tipo'], 'required'],
            [['id_negocio'], 'integer', 'min' => 1],
            [['capacidad'], 'integer', 'min' => 1],
            [['activo'], 'boolean'],
            [['nombre'], 'string', 'max' => 120],
            [['descripcion'], 'string', 'max' => 255],
            ['tipo', 'in', 'range' => array_keys(self::optsTipo()), 'strict' => true],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            ['id_negocio', 'validarCambioNegocio', 'skipOnError' => true],
            ['servicios_ids', 'each', 'rule' => ['integer', 'min' => 1]],
        ];
    }

    public function validarCambioNegocio($attribute): void
    {
        if ($this->isNewRecord) {
            return;
        }

        $negocioOriginal = (int) $this->getOldAttribute('id_negocio');
        if ((int) $this->$attribute !== $negocioOriginal) {
            if ($this->getReservas()->exists() || $this->getHorarioSemanals()->exists()) {
                $this->addError(
                    $attribute,
                    Yii::t('app', 'No puedes cambiar el establecimiento de un recurso que ya tiene reservas u horarios asociados.')
                );
            }
        }
    }

    public function afterFind()
    {
        parent::afterFind();
        
        if ($this->isRelationPopulated('servicios')) {
            $this->servicios_ids = array_map(fn($s) => (int) $s->id_servicio, $this->servicios);
        } else {
            $this->servicios_ids = array_map(
                'intval',
                $this->getServicios()->select('servicio.id_servicio')->column()
            );
        }
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($this->servicios_ids === null) {
            return;
        }

        // Al desmarcar todos los checkboxes, Yii2 envía '' en lugar de []
        $rawIds = is_array($this->servicios_ids) ? $this->servicios_ids : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn($id) => $id > 0)));

        // Asegurar que los servicios pertenecen al mismo negocio que el recurso
        $idsValidos = empty($ids)
            ? []
            : array_map(
                'intval',
                Servicio::find()
                    ->select('id_servicio')
                    ->where(['id_servicio' => $ids, 'id_negocio' => $this->id_negocio])
                    ->column()
            );

        $idsActuales = $insert
            ? []
            : array_map('intval', $this->getServicios()->select('servicio.id_servicio')->column());

        $aEliminar = array_values(array_diff($idsActuales, $idsValidos));
        $aAgregar = array_values(array_diff($idsValidos, $idsActuales));

        if (empty($aEliminar) && empty($aAgregar)) {
            return;
        }

        Yii::$app->db->transaction(function () use ($aEliminar, $aAgregar) {
            if (!empty($aEliminar)) {
                Yii::$app->db->createCommand()
                    ->delete('recurso_servicio', [
                        'id_recurso' => $this->id_recurso,
                        'id_servicio' => $aEliminar,
                    ])
                    ->execute();
            }
            if (!empty($aAgregar)) {
                $filas = array_map(fn($idServicio) => [$this->id_recurso, $idServicio], $aAgregar);
                Yii::$app->db->createCommand()
                    ->batchInsert('recurso_servicio', ['id_recurso', 'id_servicio'], $filas)
                    ->execute();
            }
        });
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
            'servicios_ids' => Yii::t('app', 'Servicios asociados'),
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
        return self::optsTipo()[$this->tipo] ?? Yii::t('app', 'Tipo desconocido');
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
