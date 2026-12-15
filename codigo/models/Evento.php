<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class Evento extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%evento}}';
    }

    public function rules(): array
    {
        return [
            [['id_negocio', 'titulo', 'slug', 'fecha_inicio', 'fecha_fin', 'aforo_total'], 'required'],
            [['id_negocio', 'aforo_total'], 'integer', 'min' => 1],
            [['precio_entrada'], 'number', 'min' => 0],
            [['precio_entrada'], 'default', 'value' => 0.00],
            [['activo'], 'boolean'],
            [['activo'], 'default', 'value' => 1],
            [['descripcion'], 'string'],
            [['titulo'], 'string', 'max' => 180],
            [['slug'], 'string', 'max' => 200],
            [['slug'], 'unique'],
            [['cartel_url'], 'string', 'max' => 255],
            [['fecha_inicio', 'fecha_fin'], 'safe'],
            ['fecha_fin', 'validarFechas'],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
        ];
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        foreach (['fecha_inicio', 'fecha_fin'] as $campo) {
            if (!empty($this->$campo) && str_contains((string)$this->$campo, 'T')) {
                $this->$campo = str_replace('T', ' ', (string)$this->$campo);
                if (strlen((string)$this->$campo) === 16) {
                    $this->$campo .= ':00';
                }
            }
        }
        return true;
    }

    public function validarFechas(string $attribute): void
    {
        if (!empty($this->fecha_inicio) && !empty($this->fecha_fin)) {
            if (strtotime((string)$this->fecha_fin) < strtotime((string)$this->fecha_inicio)) {
                $this->addError($attribute, 'La fecha de fin debe ser posterior o igual a la fecha de inicio.');
            }
        }
    }

    public function attributeLabels(): array
    {
        return [
            'id_evento' => 'ID',
            'id_negocio' => 'Ubicación / Organizador',
            'titulo' => 'Título del evento',
            'slug' => 'Slug URL',
            'descripcion' => 'Descripción',
            'fecha_inicio' => 'Fecha y hora de inicio',
            'fecha_fin' => 'Fecha y hora de fin',
            'aforo_total' => 'Aforo total',
            'precio_entrada' => 'Precio entrada (€)',
            'cartel_url' => 'URL del cartel',
            'activo' => 'Activo / Inscripciones abiertas',
        ];
    }

    public function getNegocio(): ActiveQuery
    {
        return $this->hasOne(Negocio::class, ['id_negocio' => 'id_negocio']);
    }

    public function getAsistentes(): ActiveQuery
    {
        return $this->hasMany(AsistenteEvento::class, ['id_evento' => 'id_evento'])
            ->orderBy(['fecha_inscripcion' => SORT_DESC]);
    }

    public function getAnuncios(): ActiveQuery
    {
        return $this->hasMany(Anuncio::class, ['id_evento' => 'id_evento'])
            ->andWhere(['visible' => 1]);
    }

    public function getPlazasOcupadas(): int
    {
        return (int)$this->getAsistentes()->sum('num_entradas');
    }

    public function getPlazasDisponibles(): int
    {
        return max(0, (int)$this->aforo_total - $this->getPlazasOcupadas());
    }

    public function estaAbiertoInscripcion(): bool
    {
        return (int)$this->activo === 1
            && strtotime((string)$this->fecha_inicio) > time()
            && $this->getPlazasDisponibles() > 0;
    }

    public function getEstadoDisponibilidad(): array
    {
        if ((int)$this->activo !== 1) {
            return ['Cerrado / Cancelado', 'ro-status-cerrado'];
        }
        if (strtotime((string)$this->fecha_inicio) <= time()) {
            return ['Finalizado / En curso', 'ro-status-cerrado'];
        }
        $libres = $this->getPlazasDisponibles();
        if ($libres <= 0) {
            return ['Aforo completo', 'ro-status-completo'];
        }
        if ($libres <= max(3, (int)ceil($this->aforo_total * 0.15))) {
            return ["Últimas {$libres} plazas", 'ro-status-pocas'];
        }
        return ["{$libres} plazas disponibles", 'ro-status-disponible'];
    }
}
