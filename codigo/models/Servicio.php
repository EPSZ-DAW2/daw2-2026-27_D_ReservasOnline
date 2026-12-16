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
 * @property ListasEspera[] $listasEspera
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
            [['nombre'], 'trim'],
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
            [['importe_fianza'], 'number', 'min' => 0.01, 'when' => function ($model) {
                return (bool)$model->requiere_fianza;
            }, 'whenClient' => "function (attribute, value) {
                return $('#servicio-requiere_fianza').is(':checked');
            }", 'message' => 'El importe de la fianza debe ser mayor que 0 si se requiere fianza.'],
            [['importe_fianza'], 'compare', 'compareAttribute' => 'precio', 'operator' => '<=', 'type' => 'number', 'when' => function ($model) {
                return (bool)$model->requiere_fianza;
            }, 'message' => 'La fianza no puede ser superior al precio del servicio.'],
            [['nombre'], 'string', 'max' => 150],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
        ];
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
     * Gets query for [[ListasEspera]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getListasEspera()
    {
        return $this->hasMany(ListasEspera::class, ['id_servicio' => 'id_servicio']);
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
