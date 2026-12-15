<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class AsistenteEvento extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%asistente_evento}}';
    }

    public function rules(): array
    {
        return [
            [['id_evento', 'id_usuario', 'num_entradas'], 'required'],
            [['id_evento', 'id_usuario', 'id_pago'], 'integer'],
            [['num_entradas'], 'integer', 'min' => 1, 'max' => 20],
            [['asistencia_confirmada'], 'boolean'],
            [['asistencia_confirmada'], 'default', 'value' => 0],
            [['codigo_entrada_qr'], 'string', 'max' => 100],
            [['codigo_entrada_qr'], 'unique'],
            ['num_entradas', 'validarAforoDisponible'],
        ];
    }

    public function validarAforoDisponible(string $attribute): void
    {
        $evento = Evento::findOne($this->id_evento);
        if (!$evento) {
            $this->addError('id_evento', 'El evento seleccionado no existe.');
            return;
        }
        $disponibles = $evento->getPlazasDisponibles();
        if ((int)$this->num_entradas > $disponibles) {
            $this->addError($attribute, "Solo quedan {$disponibles} plaza(s) disponible(s) para este evento.");
        }
    }

    public function beforeValidate(): bool
    {
        if (empty($this->codigo_entrada_qr)) {
            $this->codigo_entrada_qr = 'QR-EV' . $this->id_evento . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
        }
        return parent::beforeValidate();
    }

    public function getEvento(): ActiveQuery
    {
        return $this->hasOne(Evento::class, ['id_evento' => 'id_evento']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'id_usuario']);
    }
}
