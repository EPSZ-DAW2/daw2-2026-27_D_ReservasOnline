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
 * @property Evento|null $evento
 * @property Negocio|null $negocio
 * @property Patrocinador $patrocinador
 * @property Sector|null $sector
 */
class Anuncio extends \yii\db\ActiveRecord
{
    public const SCENARIO_ADMIN = 'admin';

    public static function tableName()
    {
        return 'anuncio';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_ADMIN] = $scenarios[self::SCENARIO_DEFAULT];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(
            fn($attr) => in_array($attr, ['id_patrocinador', 'prioridad'], true) ? "!$attr" : $attr,
            $scenarios[self::SCENARIO_DEFAULT]
        );
        return $scenarios;
    }

    public function rules()
    {
        return [
            [['id_patrocinador', 'id_negocio', 'id_sector', 'id_evento', 'prioridad',
                'titulo', 'descripcion', 'imagen', 'fecha_inicio', 'fecha_fin'],
                'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_negocio', 'id_sector', 'id_evento'], 'filter', 'skipOnArray' => true,
                'filter' => fn($v) => ($v === '' || $v === '0' || $v === 0) ? null : $v],
            [['prioridad'], 'default', 'value' => 0],
            [['visible'], 'default', 'value' => 1],

            [['id_patrocinador', 'titulo', 'descripcion', 'imagen', 'fecha_inicio', 'fecha_fin'], 'required'],
            [['id_patrocinador', 'id_negocio', 'id_sector', 'id_evento'], 'integer'],
            [['prioridad'], 'integer', 'min' => 0, 'max' => 2147483647],
            [['visible'], 'boolean'],
            [['descripcion'], 'string'],

            [['fecha_inicio', 'fecha_fin'], 'filter',
                'filter' => [Evento::class, 'normalizarFechaHora'],
                'skipOnEmpty' => true, 'skipOnArray' => true],
            [['fecha_inicio', 'fecha_fin'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
            [
                'fecha_fin', 'compare',
                'compareAttribute' => 'fecha_inicio',
                'operator' => '>=',
                'when' => fn($model) => !$model->hasErrors('fecha_inicio')
                    && !$model->hasErrors('fecha_fin')
                    && !empty($model->fecha_inicio)
                    && !empty($model->fecha_fin),
                'whenClient' => 'function() { return false; }',
                'message' => Yii::t('app', 'La fecha de fin debe ser igual o posterior a la fecha de inicio.'),
            ],

            [['titulo'], 'string', 'max' => 100],
            [['imagen'], 'string', 'max' => 255],
            [['imagen'], 'match', 'not' => true, 'pattern' => '/^(?:javascript|data|vbscript):/i',
                'message' => Yii::t('app', 'La ruta o URL de la imagen no es válida.')],

            [['id_evento'], 'exist', 'skipOnError' => true, 'targetClass' => Evento::class, 'targetAttribute' => ['id_evento' => 'id_evento']],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            [['id_patrocinador'], 'exist', 'skipOnError' => true, 'targetClass' => Patrocinador::class, 'targetAttribute' => ['id_patrocinador' => 'id_patrocinador']],
            [['id_sector'], 'exist', 'skipOnError' => true, 'targetClass' => Sector::class, 'targetAttribute' => ['id_sector' => 'id_sector']],
        ];
    }

    public function esVigente(): bool
    {
        if ((int) $this->visible !== 1 || empty($this->fecha_inicio) || empty($this->fecha_fin)) {
            return false;
        }

        $ahora = date('Y-m-d H:i:s');
        return $this->fecha_inicio <= $ahora && $this->fecha_fin >= $ahora;
    }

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

    public function getEvento()
    {
        return $this->hasOne(Evento::class, ['id_evento' => 'id_evento']);
    }

    public function getNegocio()
    {
        return $this->hasOne(Negocio::class, ['id_negocio' => 'id_negocio']);
    }

    public function getPatrocinador()
    {
        return $this->hasOne(Patrocinador::class, ['id_patrocinador' => 'id_patrocinador']);
    }

    public function getSector()
    {
        return $this->hasOne(Sector::class, ['id_sector' => 'id_sector']);
    }
}