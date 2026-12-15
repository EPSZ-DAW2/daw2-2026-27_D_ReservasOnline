<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class Sector extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%sector}}';
    }

    public function getNegocios(): ActiveQuery
    {
        return $this->hasMany(Negocio::class, ['id_sector' => 'id_sector']);
    }

    public static function getListaDesplegable(): array
    {
        return static::find()
            ->select(['nombre', 'id_sector'])
            ->indexBy('id_sector')
            ->orderBy(['nombre' => SORT_ASC])
            ->column();
    }
}
