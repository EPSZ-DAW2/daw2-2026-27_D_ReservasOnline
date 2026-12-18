<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "servicio".
 *
 * @property int $id_servicio
 * @property int $id_negocio
 * @property string $nombre
 * @property string|null $descripcion
 * @property int $duracion_minutos
 * @property float $precio
 * @property int $requiere_fianza
 * @property float $importe_fianza
 * @property int $activo
 *
 * @property ListaEspera[] $listaEspera
 * @property Negocio $negocio
 * @property RecursoServicio[] $recursosServicios
 * @property Recurso[] $recursos
 * @property Reserva[] $reservas
 */
class Servicio extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'servicio';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_negocio', 'nombre', 'descripcion', 'duracion_minutos', 'precio', 'requiere_fianza', 'importe_fianza', 'activo'],
                'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['descripcion'], 'default', 'value' => null],
            [['duracion_minutos'], 'default', 'value' => 60],
            [['precio', 'importe_fianza'], 'default', 'value' => 0.00],
            [['requiere_fianza'], 'default', 'value' => 0],
            [['activo'], 'default', 'value' => 1],

            [['id_negocio', 'nombre'], 'required'],
            [['id_negocio'], 'integer'],
            [['duracion_minutos'], 'integer', 'min' => 1],
            [['requiere_fianza', 'activo'], 'boolean'],
            [['descripcion'], 'string'],
            [['precio', 'importe_fianza'], 'number', 'min' => 0, 'max' => 99999999.99],
            [['importe_fianza'], 'number',
                'min' => 0.01,
                'skipOnError' => true,
                'when' => fn($model) => !$model->hasErrors('requiere_fianza') && (bool) $model->requiere_fianza,
                'whenClient' => "function (attribute, value) { return $('#servicio-requiere_fianza').is(':checked'); }",
                'tooSmall' => Yii::t('app', 'El importe de la fianza debe ser mayor que 0 si se requiere fianza.'),
            ],
            [['importe_fianza'], 'compare',
                'compareAttribute' => 'precio',
                'operator' => '<=',
                'type' => 'number',
                'skipOnError' => true,
                'when' => fn($model) => !$model->hasErrors('requiere_fianza')
                    && !$model->hasErrors('precio')
                    && (bool) $model->requiere_fianza,
                'whenClient' => "function (attribute, value) { return $('#servicio-requiere_fianza').is(':checked'); }",
                'message' => Yii::t('app', 'La fianza no puede ser superior al precio del servicio.'),
            ],
            [['nombre'], 'string', 'max' => 150],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            ['id_negocio', 'validarCambioNegocio', 'skipOnError' => true],
        ];
    }

    public function validarCambioNegocio($attribute): void
    {
        if ($this->isNewRecord) {
            return;
        }

        $negocioOriginal = (int) $this->getOldAttribute('id_negocio');
        if ((int) $this->$attribute !== $negocioOriginal) {
            $tieneRecursos = (new \yii\db\Query())
                ->from('{{%recurso_servicio}}')
                ->where(['id_servicio' => $this->id_servicio])
                ->exists();

            if ($this->getReservas()->exists() || $this->getListaEspera()->exists() || $tieneRecursos) {
                $this->addError(
                    $attribute,
                    Yii::t('app', 'No puedes cambiar el establecimiento de un servicio que ya tiene reservas, lista de espera o recursos asociados.')
                );
            }
        }
    }

    public function beforeValidate()
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        if (!is_array($this->requiere_fianza)) {
            $valor = is_string($this->requiere_fianza) ? trim($this->requiere_fianza) : $this->requiere_fianza;
            if (in_array($valor, [0, '0', false, '', null], true)) {
                $this->importe_fianza = 0.00;
            }
        }

        return true;
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ((int) $this->requiere_fianza === 0) {
            $this->importe_fianza = 0.00;
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_servicio' => Yii::t('app', 'Servicio'),
            'id_negocio' => Yii::t('app', 'Negocio'),
            'nombre' => Yii::t('app', 'Nombre'),
            'descripcion' => Yii::t('app', 'Descripción'),
            'duracion_minutos' => Yii::t('app', 'Duración en minutos'),
            'precio' => Yii::t('app', 'Precio'),
            'requiere_fianza' => Yii::t('app', 'Requiere Fianza'),
            'importe_fianza' => Yii::t('app', 'Importe Fianza'),
            'activo' => Yii::t('app', 'Activo'),
        ];
    }

    /**
     * Gets query for [[ListaEspera]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getListaEspera()
    {
        return $this->hasMany(ListaEspera::class, ['id_servicio' => 'id_servicio']);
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
     * Gets query for [[RecursosServicios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRecursosServicios()
    {
        return $this->hasMany(RecursoServicio::class, ['id_servicio' => 'id_servicio']);
    }

    /**
     * Gets query for [[Recursos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRecursos()
    {
        return $this->hasMany(Recurso::class, ['id_recurso' => 'id_recurso'])->viaTable('recurso_servicio', ['id_servicio' => 'id_servicio']);
    }

    /**
     * Gets query for [[Reservas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getReservas()
    {
        return $this->hasMany(Reserva::class, ['id_servicio' => 'id_servicio']);
    }

}
