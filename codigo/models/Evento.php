<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "evento".
 *
 * @property int $id_evento
 * @property int $id_negocio
 * @property string $titulo
 * @property string $slug
 * @property string|null $descripcion
 * @property string $fecha_inicio
 * @property string $fecha_fin
 * @property int $aforo_total
 * @property float $precio_entrada
 * @property string|null $cartel_url
 * @property int $activo
 *
 * @property Anuncio[] $anuncios
 * @property AsistenteEvento[] $asistenteEventos
 * @property Negocio $negocio
 * @property Seguimiento[] $seguimientos
 */
class Evento extends \yii\db\ActiveRecord
{

    const INACTIVO = 0;
    const ACTIVO = 1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'evento';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descripcion', 'cartel_url'], 'default', 'value' => null],
            [['precio_entrada'], 'default', 'value' => 0.00],
            [['activo'], 'default', 'value' => self::ACTIVO],
            [['id_negocio', 'titulo', 'slug', 'fecha_inicio', 'fecha_fin', 'aforo_total'], 'required'],
            [['id_negocio'], 'integer'],
            [['aforo_total'], 'integer', 'min' => 1,
                'tooSmall' => Yii::t('app', 'El aforo debe ser mayor que cero.')],
            [['activo'], 'boolean'],
            [['descripcion'], 'string'],
            [['fecha_inicio', 'fecha_fin'], 'date',
                'format' => 'php:Y-m-d H:i:s',
                'message' => Yii::t('app', 'La fecha debe tener el formato AAAA-MM-DD HH:MM:SS.')],
            [['fecha_fin'], 'compare',
                'compareAttribute' => 'fecha_inicio',
                'operator' => '>',
                'when' => function ($model) {
                    return !empty($model->fecha_inicio) && !empty($model->fecha_fin);
                },
                'message' => Yii::t('app', 'La fecha de fin debe ser posterior a la fecha de inicio.')],
            [['precio_entrada'], 'number', 'min' => 0,
                'tooSmall' => Yii::t('app', 'El precio no puede ser negativo.')],
            [['titulo'], 'string', 'max' => 180],
            [['slug'], 'string', 'max' => 200],
            [['cartel_url'], 'string', 'max' => 255],
            [['slug'], 'unique'],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_evento' => Yii::t('app', 'Id Evento'),
            'id_negocio' => Yii::t('app', 'Id Negocio'),
            'titulo' => Yii::t('app', 'Titulo'),
            'slug' => Yii::t('app', 'Slug'),
            'descripcion' => Yii::t('app', 'Descripcion'),
            'fecha_inicio' => Yii::t('app', 'Fecha Inicio'),
            'fecha_fin' => Yii::t('app', 'Fecha Fin'),
            'aforo_total' => Yii::t('app', 'Aforo Total'),
            'precio_entrada' => Yii::t('app', 'Precio Entrada'),
            'cartel_url' => Yii::t('app', 'Cartel Url'),
            'activo' => Yii::t('app', 'Activo'),
        ];
    }

    /**
     * @return bool
     */
    public function isActivo()
    {
        return (int)$this->activo === self::ACTIVO;
    }

    /**
     * @return string
     */
    public function displayEstado()
    {
        return $this->isActivo()
            ? Yii::t('app', 'Activo')
            : Yii::t('app', 'Inactivo');
    }

    public function activar()
    {
        $this->activo = self::ACTIVO;
    }

    public function desactivar()
    {
        $this->activo = self::INACTIVO;
    }

    /**
     * Gets query for [[Anuncios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAnuncios()
    {
        return $this->hasMany(Anuncio::class, ['id_evento' => 'id_evento']);
    }

    /**
     * Gets query for [[AsistenteEventos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAsistenteEventos()
    {
        return $this->hasMany(AsistenteEvento::class, ['id_evento' => 'id_evento']);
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
     * Gets query for [[Seguimientos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeguimientos()
    {
        return $this->hasMany(Seguimiento::class, ['id_evento' => 'id_evento']);
    }

}
