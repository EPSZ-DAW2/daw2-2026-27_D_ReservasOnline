<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

class HorarioSemanal extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%horario_semanal}}';
    }

    public function getNombreDia(): string
    {
        $dias = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];
        return $dias[(int)$this->dia_semana] ?? ('Día ' . $this->dia_semana);
    }
}
