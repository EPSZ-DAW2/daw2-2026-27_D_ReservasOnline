<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "anuncio".
 *
 * @property int $id_anuncio
 * @property int $id_patrocinador
 * @property string $titulo
 * @property string $descripcion
 * @property string $imagen
 * @property int $prioridad
 * @property int $visible
 * @property int|null $id_negocio
 * @property int|null $id_sector
 * @property int|null $id_evento
 * @property string $fecha_inicio
 * @property string $fecha_fin
 *
 * @property Evento $evento
 * @property Negocio $negocio
 * @property Patrocinador $patrocinador
 * @property Sector $sector
 */
class Anuncio extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'anuncio';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['titulo', 'imagen'], 'trim'],
            [['id_negocio', 'id_sector', 'id_evento'], 'default', 'value' => null],
            [['prioridad'], 'default', 'value' => 0],
            [['visible'], 'default', 'value' => 1],
            [['id_patrocinador', 'titulo', 'descripcion', 'imagen', 'fecha_inicio', 'fecha_fin'], 'required'],
            [['id_patrocinador', 'prioridad', 'id_negocio', 'id_sector', 'id_evento'], 'integer'],
            [['visible'], 'boolean'],
            [['descripcion'], 'string'],
            [['fecha_inicio', 'fecha_fin'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
            [['fecha_fin'], 'compare', 'compareAttribute' => 'fecha_inicio', 'operator' => '>=', 'message' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.'],
            [['titulo'], 'string', 'max' => 100],
            [['imagen'], 'string', 'max' => 255],
            [['id_evento'], 'exist', 'skipOnError' => true, 'targetClass' => Evento::class, 'targetAttribute' => ['id_evento' => 'id_evento']],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            [['id_patrocinador'], 'exist', 'skipOnError' => true, 'targetClass' => Patrocinador::class, 'targetAttribute' => ['id_patrocinador' => 'id_patrocinador']],
            [['id_sector'], 'exist', 'skipOnError' => true, 'targetClass' => Sector::class, 'targetAttribute' => ['id_sector' => 'id_sector']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_anuncio' => Yii::t('app', 'Anuncio'),
            'id_patrocinador' => Yii::t('app', 'Patrocinador'),
            'titulo' => Yii::t('app', 'Título'),
            'descripcion' => Yii::t('app', 'Descripción'),
            'imagen' => Yii::t('app', 'Imagen'),
            'prioridad' => Yii::t('app', 'Prioridad'),
            'visible' => Yii::t('app', 'Visible'),
            'id_negocio' => Yii::t('app', 'Negocio'),
            'id_sector' => Yii::t('app', 'Sector'),
            'id_evento' => Yii::t('app', 'Evento'),
            'fecha_inicio' => Yii::t('app', 'Fecha de inicio'),
            'fecha_fin' => Yii::t('app', 'Fecha de fin'),
        ];
    }

    /**
     * Gets query for [[Evento]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEvento()
    {
        return $this->hasOne(Evento::class, ['id_evento' => 'id_evento']);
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
     * Gets query for [[Patrocinador]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPatrocinador()
    {
        return $this->hasOne(Patrocinador::class, ['id_patrocinador' => 'id_patrocinador']);
    }

    /**
     * Gets query for [[Sector]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSector()
    {
        return $this->hasOne(Sector::class, ['id_sector' => 'id_sector']);
    }

}
