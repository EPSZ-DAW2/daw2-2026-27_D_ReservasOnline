<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "pago".
 *
 * @property int $id_pago
 * @property int|null $id_reserva NULL si el pago corresponde a una entrada de evento
 * @property string $metodo_pago
 * @property string $tipo_cobro
 * @property float $importe
 * @property string $moneda
 * @property string|null $referencia_pasarela
 * @property string $estado_pago
 * @property string $fecha_hora
 *
 * @property AsistenteEvento[] $asistenteEventos
 * @property Reserva|null $reserva
 */
class Pago extends \yii\db\ActiveRecord
{

    /**
     * ENUM field values
     */
    const METODO_PAGO_TARJETA = 'tarjeta';
    const METODO_PAGO_PAYPAL = 'paypal';
    const METODO_PAGO_OTRO = 'otro';
    const TIPO_COBRO_TOTAL = 'total';
    const TIPO_COBRO_FIANZA = 'fianza';
    const ESTADO_PAGO_PENDIENTE = 'pendiente';
    const ESTADO_PAGO_PAGADO = 'pagado';
    const ESTADO_PAGO_REEMBOLSADO_PARCIAL = 'reembolsado_parcial';
    const ESTADO_PAGO_REEMBOLSADO_TOTAL = 'reembolsado_total';
    const ESTADO_PAGO_FALLIDO = 'fallido';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'pago';
    }

    public const SCENARIO_ADMIN = 'admin';

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $todos = $scenarios[self::SCENARIO_DEFAULT];

        $scenarios[self::SCENARIO_ADMIN] = $todos;

        // Fuera de admin, el cliente solo elige método de pago; el resto lo fija el servidor
        $scenarios[self::SCENARIO_DEFAULT] = array_map(
            fn($attr) => $attr === 'metodo_pago' ? $attr : "!$attr",
            $todos
        );

        return $scenarios;
    }

    public function beforeValidate()
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        if ($this->scenario === self::SCENARIO_DEFAULT) {
            $this->moneda = 'EUR';
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_reserva', 'moneda', 'referencia_pasarela'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            ['id_reserva', 'filter', 'skipOnEmpty' => true, 'skipOnArray' => true,
                'filter' => fn($v) => ($v === '0' || $v === 0) ? null : $v],
            [['id_reserva', 'referencia_pasarela'], 'default', 'value' => null],
            [['moneda'], 'default', 'value' => 'EUR'],
            [['moneda'], 'filter', 'filter' => 'strtoupper', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['estado_pago'], 'default', 'value' => self::ESTADO_PAGO_PENDIENTE],

            [['id_reserva'], 'integer'],
            [['metodo_pago', 'tipo_cobro', 'importe'], 'required'],
            [['importe'], 'number', 'min' => 0, 'max' => 99999999.99,
                'tooSmall' => Yii::t('app', 'El importe no puede ser negativo.')],
            [['moneda'], 'string', 'min' => 3, 'max' => 3,
                'tooShort' => Yii::t('app', 'La moneda debe tener exactamente 3 caracteres.'),
                'tooLong' => Yii::t('app', 'La moneda debe tener exactamente 3 caracteres.')],
            [['moneda'], 'match', 'pattern' => '/^[A-Z]{3}$/',
                'message' => Yii::t('app', 'La moneda debe ser un código ISO de 3 letras (ej. EUR).')],
            [['referencia_pasarela'], 'string', 'max' => 150],
            ['metodo_pago', 'in', 'range' => array_keys(self::optsMetodoPago()), 'strict' => true],
            ['tipo_cobro', 'in', 'range' => array_keys(self::optsTipoCobro()), 'strict' => true],
            ['estado_pago', 'in', 'range' => array_keys(self::optsEstadoPago()), 'strict' => true],
            [['id_reserva'], 'exist', 'skipOnError' => true, 'targetClass' => Reserva::class, 'targetAttribute' => ['id_reserva' => 'id_reserva']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_pago' => Yii::t('app', 'Id Pago'),
            'id_reserva' => Yii::t('app', 'Id Reserva'),
            'metodo_pago' => Yii::t('app', 'Metodo Pago'),
            'tipo_cobro' => Yii::t('app', 'Tipo Cobro'),
            'importe' => Yii::t('app', 'Importe'),
            'moneda' => Yii::t('app', 'Moneda'),
            'referencia_pasarela' => Yii::t('app', 'Referencia Pasarela'),
            'estado_pago' => Yii::t('app', 'Estado Pago'),
            'fecha_hora' => Yii::t('app', 'Fecha Hora'),
        ];
    }

    /**
     * Gets query for [[AsistenteEventos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAsistenteEventos()
    {
        return $this->hasMany(AsistenteEvento::class, ['id_pago' => 'id_pago']);
    }

    /**
     * Gets query for [[Reserva]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getReserva()
    {
        return $this->hasOne(Reserva::class, ['id_reserva' => 'id_reserva']);
    }


    /**
     * column metodo_pago ENUM value labels
     * @return string[]
     */
    public static function optsMetodoPago()
    {
        return [
            self::METODO_PAGO_TARJETA => Yii::t('app', 'tarjeta'),
            self::METODO_PAGO_PAYPAL => Yii::t('app', 'paypal'),
            self::METODO_PAGO_OTRO => Yii::t('app', 'otro'),
        ];
    }

    /**
     * column tipo_cobro ENUM value labels
     * @return string[]
     */
    public static function optsTipoCobro()
    {
        return [
            self::TIPO_COBRO_TOTAL => Yii::t('app', 'pago total'),
            self::TIPO_COBRO_FIANZA => Yii::t('app', 'fianza'),
        ];
    }

    /**
     * column estado_pago ENUM value labels
     * @return string[]
     */
    public static function optsEstadoPago()
    {
        return [
            self::ESTADO_PAGO_PENDIENTE => Yii::t('app', 'pendiente'),
            self::ESTADO_PAGO_PAGADO => Yii::t('app', 'pagado'),
            self::ESTADO_PAGO_REEMBOLSADO_PARCIAL => Yii::t('app', 'reembolsado_parcial'),
            self::ESTADO_PAGO_REEMBOLSADO_TOTAL => Yii::t('app', 'reembolsado_total'),
            self::ESTADO_PAGO_FALLIDO => Yii::t('app', 'fallido'),
        ];
    }

    /**
     * @return string
     */
    public function displayMetodoPago()
    {
        $opciones = self::optsMetodoPago();

        return isset($opciones[$this->metodo_pago])
            ? $opciones[$this->metodo_pago]
            : Yii::t('app', 'Método de pago desconocido');
    }

    /**
     * @return bool
     */
    public function isMetodoPagoTarjeta()
    {
        return $this->metodo_pago === self::METODO_PAGO_TARJETA;
    }

    public function setMetodoPagoToTarjeta()
    {
        $this->metodo_pago = self::METODO_PAGO_TARJETA;
    }

    /**
     * @return bool
     */
    public function isMetodoPagoPaypal()
    {
        return $this->metodo_pago === self::METODO_PAGO_PAYPAL;
    }

    public function setMetodoPagoToPaypal()
    {
        $this->metodo_pago = self::METODO_PAGO_PAYPAL;
    }

    /**
     * @return bool
     */
    public function isMetodoPagoOtro()
    {
        return $this->metodo_pago === self::METODO_PAGO_OTRO;
    }

    public function setMetodoPagoToOtro()
    {
        $this->metodo_pago = self::METODO_PAGO_OTRO;
    }

    /**
     * @return string
     */
    public function displayTipoCobro()
    {
        $opciones = self::optsTipoCobro();

        return isset($opciones[$this->tipo_cobro])
            ? $opciones[$this->tipo_cobro]
            : Yii::t('app', 'Tipo de cobro desconocido');
    }

    /**
     * @return bool
     */
    public function isTipoCobroTotal()
    {
        return $this->tipo_cobro === self::TIPO_COBRO_TOTAL;
    }

    public function setTipoCobroToTotal()
    {
        $this->tipo_cobro = self::TIPO_COBRO_TOTAL;
    }

    /**
     * @return bool
     */
    public function isTipoCobroFianza()
    {
        return $this->tipo_cobro === self::TIPO_COBRO_FIANZA;
    }

    public function setTipoCobroToFianza()
    {
        $this->tipo_cobro = self::TIPO_COBRO_FIANZA;
    }

    /**
     * @return string
     */
    public function displayEstadoPago()
    {
        $opciones = self::optsEstadoPago();

        return isset($opciones[$this->estado_pago])
            ? $opciones[$this->estado_pago]
            : Yii::t('app', 'Estado de pago desconocido');
    }

    /**
     * @return bool
     */
    public function isEstadoPagoPendiente()
    {
        return $this->estado_pago === self::ESTADO_PAGO_PENDIENTE;
    }

    public function setEstadoPagoToPendiente()
    {
        $this->estado_pago = self::ESTADO_PAGO_PENDIENTE;
    }

    /**
     * @return bool
     */
    public function isEstadoPagoPagado()
    {
        return $this->estado_pago === self::ESTADO_PAGO_PAGADO;
    }

    public function setEstadoPagoToPagado()
    {
        $this->estado_pago = self::ESTADO_PAGO_PAGADO;
    }

    /**
     * @return bool
     */
    public function isEstadoPagoReembolsadoParcial()
    {
        return $this->estado_pago === self::ESTADO_PAGO_REEMBOLSADO_PARCIAL;
    }

    public function setEstadoPagoToReembolsadoParcial()
    {
        $this->estado_pago = self::ESTADO_PAGO_REEMBOLSADO_PARCIAL;
    }

    /**
     * @return bool
     */
    public function isEstadoPagoReembolsadoTotal()
    {
        return $this->estado_pago === self::ESTADO_PAGO_REEMBOLSADO_TOTAL;
    }

    public function setEstadoPagoToReembolsadoTotal()
    {
        $this->estado_pago = self::ESTADO_PAGO_REEMBOLSADO_TOTAL;
    }

    /**
     * @return bool
     */
    public function isEstadoPagoFallido()
    {
        return $this->estado_pago === self::ESTADO_PAGO_FALLIDO;
    }

    public function setEstadoPagoToFallido()
    {
        $this->estado_pago = self::ESTADO_PAGO_FALLIDO;
    }
}
