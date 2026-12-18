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
        $esHorarioEspecial = fn($model) => !$model->hasErrors('cerrado')
            && !is_array($model->cerrado)
            && (int) $model->cerrado === 0;

        return [
            [['id_negocio', 'fecha', 'hora_apertura_especial', 'hora_cierre_especial', 'motivo'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['hora_apertura_especial', 'hora_cierre_especial', 'motivo'], 'default', 'value' => null],
            [['cerrado'], 'default', 'value' => 1],

            [['id_negocio', 'fecha'], 'required'],
            [['id_negocio'], 'integer'],
            [['cerrado'], 'boolean'],

            [['fecha'], 'date', 'format' => 'php:Y-m-d'],
            ['fecha', 'unique',
                'targetAttribute' => ['id_negocio', 'fecha'],
                'when' => fn($model) => !$model->hasErrors('id_negocio') && !$model->hasErrors('fecha'),
                'message' => Yii::t('app', 'Este negocio ya tiene una excepción configurada para esa fecha.'),
            ],

            // Horas obligatorias y validadas solo cuando cerrado == 0
            [['hora_apertura_especial', 'hora_cierre_especial'], 'required',
                'when' => $esHorarioEspecial,
                'whenClient' => 'function() { return false; }',
                'message' => Yii::t('app', 'Debes indicar la hora si el negocio abre con horario especial.'),
            ],
            [['hora_apertura_especial', 'hora_cierre_especial'], 'filter',
                'filter' => [HorarioSemanal::class, 'normalizarHora'],
                'skipOnEmpty' => true,
                'skipOnArray' => true,
                'when' => $esHorarioEspecial,
            ],
            [['hora_apertura_especial', 'hora_cierre_especial'], 'match',
                'pattern' => '/^([01]\d|2[0-3]):([0-5]\d):([0-5]\d)\z/',
                'enableClientValidation' => false,
                'when' => $esHorarioEspecial,
                'message' => Yii::t('app', 'Formato de hora no válido (HH:MM).'),
            ],
            ['hora_cierre_especial', 'compare',
                'compareAttribute' => 'hora_apertura_especial',
                'operator' => '>',
                'when' => fn($model) => $esHorarioEspecial($model)
                    && !$model->hasErrors('hora_apertura_especial')
                    && !$model->hasErrors('hora_cierre_especial')
                    && !empty($model->hora_apertura_especial)
                    && !empty($model->hora_cierre_especial),
                'whenClient' => 'function() { return false; }',
                'message' => Yii::t('app', 'La hora de cierre debe ser posterior a la de apertura.'),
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
