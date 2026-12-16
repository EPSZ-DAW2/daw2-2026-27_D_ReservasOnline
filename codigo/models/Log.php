<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "log".
 *
 * @property int $id_log
 * @property string $fecha_hora
 * @property string $nivel E:Error, A:Aviso, I:Información, D:Depuración
 * @property string $modulo
 * @property string $texto
 */
class Log extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const NIVEL_E = 'E';
    const NIVEL_A = 'A';
    const NIVEL_I = 'I';
    const NIVEL_D = 'D';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'log';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['fecha_hora'], 'safe'],
            [['texto', 'módulo'], 'trim'],
            [['nivel', 'modulo', 'texto'], 'required'],
            [['nivel', 'texto'], 'string'],
            [['modulo'], 'string', 'max' => 100],
            ['nivel', 'in', 'range' => array_keys(self::optsNivel())],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_log' => Yii::t('app', 'ID Log'),
            'fecha_hora' => Yii::t('app', 'Fecha y Hora'),
            'nivel' => Yii::t('app', 'Nivel'),
            'modulo' => Yii::t('app', 'Módulo'),
            'texto' => Yii::t('app', 'Descripción'),
        ];
    }


    /**
     * column nivel ENUM value labels
     * @return string[]
     */
    public static function optsNivel()
    {
        return [
            self::NIVEL_E => Yii::t('app', 'Error'),
            self::NIVEL_A => Yii::t('app', 'Avso'),
            self::NIVEL_I => Yii::t('app', 'Información'),
            self::NIVEL_D => Yii::t('app', 'Descripción'),
        ];
    }

    public static function registrar(string $nivel, string $modulo, string $texto): bool
    {
        $log = new self();
        $log->nivel = $nivel;
        $log->modulo = mb_substr($modulo, 0, 100);
        $log->texto = $texto;

        return $log->save();
    }

    public static function error(string $modulo, string $texto): bool
    {
        return self::registrar(self::NIVEL_E, $modulo, $texto);
    }

    public static function aviso(string $modulo, string $texto): bool
    {
        return self::registrar(self::NIVEL_A, $modulo, $texto);
    }

    public static function info(string $modulo, string $texto): bool
    {
        return self::registrar(self::NIVEL_I, $modulo, $texto);
    }

    public static function purgarAntiguos(int $dias): int
    {
        $fechaLimite = date('Y-m-d H:i:s', strtotime("-{$dias} days"));
        return self::deleteAll(['<', 'fecha_hora', $fechaLimite]);
    }

    /**
     * @return string
     */
    public function displayNivel()
    {
        return self::optsNivel()[$this->nivel];
    }

    /**
     * @return bool
     */
    public function isNivelE()
    {
        return $this->nivel === self::NIVEL_E;
    }

    public function setNivelToE()
    {
        $this->nivel = self::NIVEL_E;
    }

    /**
     * @return bool
     */
    public function isNivelA()
    {
        return $this->nivel === self::NIVEL_A;
    }

    public function setNivelToA()
    {
        $this->nivel = self::NIVEL_A;
    }

    /**
     * @return bool
     */
    public function isNivelI()
    {
        return $this->nivel === self::NIVEL_I;
    }

    public function setNivelToI()
    {
        $this->nivel = self::NIVEL_I;
    }

    /**
     * @return bool
     */
    public function isNivelD()
    {
        return $this->nivel === self::NIVEL_D;
    }

    public function setNivelToD()
    {
        $this->nivel = self::NIVEL_D;
    }
}
