<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class Servicio extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%servicio}}';
    }

    public function getNegocio(): ActiveQuery
    {
        return $this->hasOne(Negocio::class, ['id_negocio' => 'id_negocio']);
    }

    public function getRecursos(): ActiveQuery
    {
        return $this->hasMany(Recurso::class, ['id_recurso' => 'id_recurso'])
            ->viaTable('{{%recurso_servicio}}', ['id_servicio' => 'id_servicio']);
    }

    public function getAforoMaximo(): int
    {
        $sum = (int)$this->getRecursos()->where(['activo' => 1])->sum('capacidad');
        return $sum > 0 ? $sum : 1;
    }
}
