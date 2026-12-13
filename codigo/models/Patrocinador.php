<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "patrocinador".
 *
 * @property int $id_patrocinador Mismo ID que id_usuario (relación 1:1)
 * @property string $nif_cif
 * @property string $razon_social
 * @property string|null $telefono_comercial
 * @property string|null $web_url
 * @property string $fecha_alta
 *
 * @property Anuncio[] $anuncios
 * @property Usuario $usuario
 */
class Patrocinador extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'patrocinador';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['telefono_comercial', 'web_url'], 'default', 'value' => null],
            [['nif_cif', 'razon_social', 'telefono_comercial', 'web_url'], 'trim'],
            [['id_patrocinador', 'nif_cif', 'razon_social'], 'required'],
            [['id_patrocinador'], 'integer'],
            [['fecha_alta'], 'safe'],

            // Normalizar NIF/CIF a mayúsculas antes de validar
            ['nif_cif', 'filter', 'filter' => function ($value) {
                return $value !== null ? strtoupper($value) : null;
            }],
            ['nif_cif', 'match',
                'pattern' => '/^([ABCDEFGHJKLMNPQRSUVW]\d{7}[0-9A-J]|\d{8}[TRWAGMYFPDXBNJZSQVHLCKE]|[XYZ]\d{7}[TRWAGMYFPDXBNJZSQVHLCKE])$/',
                'message' => Yii::t('app', 'Introduce un NIF, NIE o CIF válido (ej. B12345678 o 12345678Z).')
            ],
            [['nif_cif'], 'unique', 'message' => Yii::t('app', 'Este NIF/CIF ya está registrado.')],

            [['razon_social'], 'string', 'max' => 150],
            [['telefono_comercial'], 'match', 'pattern' => '/^[0-9+\s()-]{6,25}$/', 'message' => Yii::t('app', 'Teléfono no válido.')],

            // Valida que sea una URL real y añade https:// si el usuario escribe www
            [['web_url'], 'url', 'defaultScheme' => 'https'],
            [['web_url'], 'string', 'max' => 255],

            [['id_patrocinador'], 'unique', 'message' => Yii::t('app', 'Este usuario ya tiene ficha de patrocinador.')],
            [['id_patrocinador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['id_patrocinador' => 'id_usuario']],
        ];
    }
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert && $this->usuario && $this->usuario->rol !== 'patrocinador') {
            $this->usuario->rol = 'patrocinador';
            $this->usuario->save(false, ['rol']);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_patrocinador' => Yii::t('app', 'Usuario'),
            'nif_cif' => Yii::t('app', 'NIF / CIF'),
            'razon_social' => Yii::t('app', 'Razón social'),
            'telefono_comercial' => Yii::t('app', 'Teléfono comercial'),
            'web_url' => Yii::t('app', 'Sitio web'),
            'fecha_alta' => Yii::t('app', 'Fecha de alta'),
        ];
    }

    /**
     * Gets query for [[Anuncios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAnuncios()
    {
        return $this->hasMany(Anuncio::class, ['id_patrocinador' => 'id_patrocinador']);
    }

    /**
     * Gets query for [[Usuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'id_patrocinador']);
    }

}
