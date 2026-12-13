<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "excepcion_calendario".
 *
 * @property int $id_excepcion_calendario
 * @property int $id_negocio
 * @property string $fecha
 * @property int $cerrado 1=Cerrado completamente, 0=Horario especial
 * @property string|null $hora_apertura_especial
 * @property string|null $hora_cierre_especial
 * @property string|null $motivo
 *
 * @property Negocio $negocio
 */
class ExcepcionCalendario extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'excepcion_calendario';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['hora_apertura_especial', 'hora_cierre_especial', 'motivo'], 'default', 'value' => null],
            [['cerrado'], 'default', 'value' => 1],
            [['id_negocio', 'fecha'], 'required'],
            [['id_negocio'], 'integer'],
            [['cerrado'], 'boolean'],

            // Validar formato de fecha YYYY-MM-DD 
            [['fecha'], 'date', 'format' => 'php:Y-m-d'],

            // Evitar que un negocio cree dos excepciones para el mismo día
            ['fecha', 'unique', 'targetAttribute' => ['id_negocio', 'fecha'],
                'message' => Yii::t('app', 'Este negocio ya tiene una excepción configurada para esa fecha.')
            ],

            // Horas obligatorias solo si cerrado == 0 
            [['hora_apertura_especial', 'hora_cierre_especial'], 'required',
                'when' => function ($model) {
                    return (int)$model->cerrado === 0;
                },
                'message' => Yii::t('app', 'Debes indicar la hora si el negocio abre con horario especial.')
            ],

            // Validar formato HH:MM o HH:MM:SS
            [['hora_apertura_especial', 'hora_cierre_especial'], 'match',
                'pattern' => '/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/',
                'message' => Yii::t('app', 'Formato de hora no válido (HH:MM).')
            ],

            // Validar que el cierre sea posterior a la apertura cuando hay horario especial
            ['hora_cierre_especial', 'compare', 'compareAttribute' => 'hora_apertura_especial', 'operator' => '>',
                'when' => function ($model) {
                    return (int)$model->cerrado === 0 && !empty($model->hora_apertura_especial) && !empty($model->hora_cierre_especial);
                },
                'message' => Yii::t('app', 'La hora de cierre debe ser posterior a la de apertura.')
            ],

            [['motivo'], 'string', 'max' => 200],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ((int)$this->cerrado === 1) {
            $this->hora_apertura_especial = null;
            $this->hora_cierre_especial = null;
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_excepcion_calendario' => Yii::t('app', 'ID Excepción'),
            'id_negocio' => Yii::t('app', 'Negocio'),
            'fecha' => Yii::t('app', 'Fecha'),
            'cerrado' => Yii::t('app', 'Cerrado todo el día'),
            'hora_apertura_especial' => Yii::t('app', 'Hora de apertura especial'),
            'hora_cierre_especial' => Yii::t('app', 'Hora de cierre especial'),
            'motivo' => Yii::t('app', 'Motivo'),
        ];
    }

    public function displayEstado()
    {
        if ((int)$this->cerrado === 1) {
            return Yii::t('app', 'Cerrado todo el día');
        }
        return Yii::t('app', 'Horario especial ({inicio} - {fin})', [
            'inicio' => substr((string)$this->hora_apertura_especial, 0, 5),
            'fin' => substr((string)$this->hora_cierre_especial, 0, 5),
        ]);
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

}
