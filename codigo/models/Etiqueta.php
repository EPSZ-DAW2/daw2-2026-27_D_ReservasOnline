<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "etiqueta".
 *
 * @property int $id_etiqueta
 * @property string $nombre
 * @property string|null $descripcion
 * @property boolean $revisada
 *
 * @property NegocioEtiqueta[] $negocioEtiquetas
 * @property Negocio[] $negocios
 */
class Etiqueta extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'etiqueta';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre', 'descripcion'], 'trim'],
            [['nombre'], 'filter', 'filter' => 'mb_strtolower'],
            [['descripcion'], 'default', 'value' => null],
            [['revisada'], 'default', 'value' => 0],
            [['nombre'], 'required'],
            [['revisada'], 'boolean'],
            [['nombre'], 'string', 'max' => 50],
            [['descripcion'], 'string', 'max' => 255],
            [['nombre'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_etiqueta' => Yii::t('app', 'Etiqueta'),
            'nombre' => Yii::t('app', 'Nombre'),
            'descripcion' => Yii::t('app', 'Descripción'),
            'revisada' => Yii::t('app', 'Revisada'),
        ];
    }

    /**
     * Gets query for [[NegocioEtiquetas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getNegocioEtiquetas()
    {
        return $this->hasMany(NegocioEtiqueta::class, ['id_etiqueta' => 'id_etiqueta']);
    }

    /**
     * Gets query for [[Negocios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getNegocios()
    {
        return $this->hasMany(Negocio::class, ['id_negocio' => 'id_negocio'])->viaTable('negocio_etiqueta', ['id_etiqueta' => 'id_etiqueta']);
    }

}
