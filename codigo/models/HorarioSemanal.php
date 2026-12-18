<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "horario_semanal".
 *
 * @property int $id_horario_semanal
 * @property int $id_negocio
 * @property int|null $id_recurso
 * @property int $dia_semana 1=Lunes, 2=Martes ... 7=Domingo
 * @property string $hora_apertura
 * @property string $hora_cierre
 *
 * @property Negocio $negocio
 * @property Recurso $recurso
 */
class HorarioSemanal extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'horario_semanal';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_negocio', 'id_recurso', 'dia_semana', 'hora_apertura', 'hora_cierre'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            ['id_recurso', 'filter', 'skipOnEmpty' => true, 'skipOnArray' => true,
                'filter' => fn($v) => ($v === '0' || $v === 0) ? null : $v],
            [['id_recurso'], 'default', 'value' => null],
            [['id_negocio', 'dia_semana', 'hora_apertura', 'hora_cierre'], 'required'],
            [['id_negocio', 'id_recurso'], 'integer'],
            [['dia_semana'], 'integer', 'min' => 1, 'max' => 7],

            // Normaliza HH:MM a HH:MM:00 para que las comparaciones y filtros sean consistentes
            [['hora_apertura', 'hora_cierre'], 'filter', 'filter' => [self::class, 'normalizarHora'], 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['hora_apertura', 'hora_cierre'], 'match',
                'pattern' => '/^([01]\d|2[0-3]):([0-5]\d):([0-5]\d)\z/',
                'enableClientValidation' => false,
                'message' => Yii::t('app', 'Formato de hora no válido (HH:MM).'),
            ],

            ['hora_cierre', 'compare',
                'compareAttribute' => 'hora_apertura',
                'operator' => '>',
                'when' => fn($model) => !$model->hasErrors('hora_apertura')
                    && !$model->hasErrors('hora_cierre')
                    && !empty($model->hora_apertura)
                    && !empty($model->hora_cierre),
                'whenClient' => 'function() { return false; }',
                'message' => Yii::t('app', 'La hora de cierre debe ser posterior a la de apertura.'),
            ],

            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
            [['id_recurso'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true, 'targetClass' => Recurso::class, 'targetAttribute' => ['id_recurso' => 'id_recurso']],
            [['id_recurso'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
                'when' => fn($model) => !$model->hasErrors('id_negocio'),
                'targetClass' => Recurso::class,
                'targetAttribute' => [
                    'id_recurso' => 'id_recurso',
                    'id_negocio' => 'id_negocio',
                ],
                'message' => Yii::t('app', 'El recurso seleccionado no pertenece a este negocio.'),
            ],
        ];
    }

    public static function normalizarHora($valor)
    {
        if (!is_string($valor) || $valor === '') {
            return $valor;
        }
        $limpio = trim($valor);
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)\z/', $limpio)) {
            return $limpio . ':00';
        }
        return $limpio;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_horario_semanal' => Yii::t('app', 'Id Horario'),
            'id_negocio' => Yii::t('app', 'Negocio'),
            'id_recurso' => Yii::t('app', 'Recurso específico (opcional)'),
            'dia_semana' => Yii::t('app', 'Dia de la semana'),
            'hora_apertura' => Yii::t('app', 'Hora de apertura'),
            'hora_cierre' => Yii::t('app', 'Hora de cierre'),
        ];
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
     * Gets query for [[Recurso]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRecurso()
    {
        return $this->hasOne(Recurso::class, ['id_recurso' => 'id_recurso']);
    }

    public static function optsDiaSemana()
    {
        return [
            1 => Yii::t('app', 'Lunes'),
            2 => Yii::t('app', 'Martes'),
            3 => Yii::t('app', 'Miércoles'),
            4 => Yii::t('app', 'Jueves'),
            5 => Yii::t('app', 'Viernes'),
            6 => Yii::t('app', 'Sábado'),
            7 => Yii::t('app', 'Domingo'),
        ];
    }

    public function displayDiaSemana()
    {
        return self::optsDiaSemana()[$this->dia_semana] ?? '';
    }

}
