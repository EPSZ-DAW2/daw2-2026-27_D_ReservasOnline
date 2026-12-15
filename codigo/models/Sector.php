<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "sector".
 *
 * @property int $id_sector
 * @property int|null $id_sector_padre
 * @property string $nombre
 * @property string $slug
 * @property string|null $descripcion
 *
 * @property Anuncio[] $anuncios
 * @property Negocio[] $negocios
 * @property Sector $sectorPadre
 * @property Sector[] $sectoresHijos
 * @property Seguimiento[] $seguimientos
 */
class Sector extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'sector';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_sector_padre', 'descripcion'], 'default', 'value' => null],
            [['id_sector_padre'], 'integer'],
            [['nombre', 'slug'], 'required'],
            [['nombre', 'slug'], 'trim'],
            [['descripcion'], 'string'],
            [['nombre'], 'string', 'max' => 100],
            [['slug'], 'string', 'max' => 120],
            [['slug'], 'unique'],
            [['id_sector_padre'], 'exist', 'skipOnError' => true, 'targetClass' => Sector::class, 'targetAttribute' => ['id_sector_padre' => 'id_sector']],
            [['id_sector_padre'], 'compare', 'compareAttribute' => 'id_sector', 'operator' => '!=', 'when' => function ($model) {
                return !$model->isNewRecord;
            }, 'message' => 'Un sector no puede ser padre de sí mismo.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_sector' => Yii::t('app', 'Sector'),
            'id_sector_padre' => Yii::t('app', 'Sector Padre'),
            'nombre' => Yii::t('app', 'Nombre'),
            'slug' => Yii::t('app', 'Slug'),
            'descripcion' => Yii::t('app', 'Descripción'),
        ];
    }

    /**
     * Gets query for [[Anuncios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAnuncios()
    {
        return $this->hasMany(Anuncio::class, ['id_sector' => 'id_sector']);
    }

    /**
     * Gets query for [[Negocios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getNegocios()
    {
        return $this->hasMany(Negocio::class, ['id_sector' => 'id_sector']);
    }

    /**
     * Gets query for [[Sector]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSectorPadre()
    {
        return $this->hasOne(Sector::class, ['id_sector' => 'id_sector_padre']);
    }

    /**
     * Gets query for [[Sectores]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSectoresHijos()
    {
        return $this->hasMany(Sector::class, ['id_sector_padre' => 'id_sector']);
    }

    /**
     * Gets query for [[Seguimientos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeguimientos()
    {
        return $this->hasMany(Seguimiento::class, ['id_sector' => 'id_sector']);
    }

}
