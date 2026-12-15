<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

class Recurso extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%recurso}}';
    }
}
