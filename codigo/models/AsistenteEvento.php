<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "asistente_evento".
 *
 * @property int $id_asistente_evento
 * @property int $id_evento
 * @property int $id_usuario
 * @property string $codigo_entrada_qr
 * @property int $num_entradas
 * @property int|null $id_pago
 * @property string $fecha_inscripcion
 * @property int $asistencia_confirmada
 *
 * @property Evento $evento
 * @property Pago $pago
 * @property Usuario $usuario
 */
class AsistenteEvento extends \yii\db\ActiveRecord
{

    const ASISTENCIA_NO_CONFIRMADA = 0;
    const ASISTENCIA_CONFIRMADA = 1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'asistente_evento';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['codigo_entrada_qr'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_pago'], 'default', 'value' => null],
            [['num_entradas'], 'default', 'value' => 1],
            [['asistencia_confirmada'], 'default', 'value' => self::ASISTENCIA_NO_CONFIRMADA],
            [['id_evento', 'id_usuario', 'codigo_entrada_qr'], 'required'],
            [['id_evento', 'id_usuario', 'id_pago'], 'integer'],
            [['num_entradas'], 'integer', 'min' => 1],
            [['asistencia_confirmada'], 'boolean'],
            [['codigo_entrada_qr'], 'string', 'max' => 100],
            [['codigo_entrada_qr'], 'unique'],
            [['id_evento'], 'exist', 'skipOnError' => true, 'targetClass' => Evento::class, 'targetAttribute' => ['id_evento' => 'id_evento']],
            [['id_pago'], 'exist', 'skipOnError' => true, 'targetClass' => Pago::class, 'targetAttribute' => ['id_pago' => 'id_pago']],
            [['id_usuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['id_usuario' => 'id_usuario']],
        ];
    }

    public static function generarCodigoQr(int $idEvento): string
    {
        do {
            $codigo = 'EVT-' . $idEvento . '-' . strtoupper(bin2hex(random_bytes(6)));
        } while (static::find()->where(['codigo_entrada_qr' => $codigo])->exists());

        return $codigo;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_asistente_evento' => Yii::t('app', 'Id Asistente Evento'),
            'id_evento' => Yii::t('app', 'Id Evento'),
            'id_usuario' => Yii::t('app', 'Id Usuario'),
            'codigo_entrada_qr' => Yii::t('app', 'Codigo Entrada Qr'),
            'num_entradas' => Yii::t('app', 'Num Entradas'),
            'id_pago' => Yii::t('app', 'Id Pago'),
            'fecha_inscripcion' => Yii::t('app', 'Fecha Inscripcion'),
            'asistencia_confirmada' => Yii::t('app', 'Asistencia Confirmada'),
        ];
    }

    /**
     * @return bool
     */
    public function isAsistenciaConfirmada()
    {
        return (int)$this->asistencia_confirmada === self::ASISTENCIA_CONFIRMADA;
    }

    /**
     * @return string
     */
    public function displayAsistenciaConfirmada()
    {
        return $this->isAsistenciaConfirmada()
            ? Yii::t('app', 'Asistencia confirmada')
            : Yii::t('app', 'Asistencia no confirmada');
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
     * Gets query for [[Pago]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPago()
    {
        return $this->hasOne(Pago::class, ['id_pago' => 'id_pago']);
    }

    /**
     * Gets query for [[Usuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'id_usuario']);
    }

}
