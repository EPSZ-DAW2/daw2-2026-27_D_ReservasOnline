<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class Negocio extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%negocio}}';
    }

    public function rules(): array
    {
        return [
            [['id_usuario_gestor', 'id_sector', 'nombre', 'slug', 'direccion', 'ciudad'], 'required'],
            [['id_usuario_gestor', 'id_sector', 'margen_cancelacion'], 'integer', 'min' => 0],
            [['activo'], 'boolean'],
            [['activo'], 'default', 'value' => 1],
            [['margen_cancelacion'], 'default', 'value' => 24],
            [['descripcion'], 'string'],
            [['nombre', 'email_contacto'], 'string', 'max' => 150],
            [['email_contacto'], 'email'],
            [['slug'], 'string', 'max' => 170],
            [['slug'], 'unique'],
            [['direccion'], 'string', 'max' => 255],
            [['ciudad'], 'string', 'max' => 100],
            [['codigo_postal'], 'string', 'max' => 15],
            [['telefono'], 'string', 'max' => 25],
            [['id_sector'], 'exist', 'skipOnError' => true, 'targetClass' => Sector::class, 'targetAttribute' => ['id_sector' => 'id_sector']],
            [['id_usuario_gestor'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['id_usuario_gestor' => 'id_usuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id_negocio' => 'ID',
            'id_usuario_gestor' => 'Gestor responsable',
            'id_sector' => 'Sector',
            'nombre' => 'Nombre comercial / Ubicación',
            'slug' => 'Slug URL',
            'descripcion' => 'Descripción pública',
            'direccion' => 'Dirección',
            'ciudad' => 'Ciudad',
            'codigo_postal' => 'Código postal',
            'telefono' => 'Teléfono',
            'email_contacto' => 'Correo de contacto',
            'margen_cancelacion' => 'Margen cancelación (horas)',
            'activo' => 'Visible / Activo',
            'fecha_creacion' => 'Fecha de alta',
        ];
    }

    public function getSector(): ActiveQuery
    {
        return $this->hasOne(Sector::class, ['id_sector' => 'id_sector']);
    }

    public function getGestor(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'id_usuario_gestor']);
    }

    public function getServicios(): ActiveQuery
    {
        return $this->hasMany(Servicio::class, ['id_negocio' => 'id_negocio']);
    }

    public function getServiciosActivos(): ActiveQuery
    {
        return $this->getServicios()->andWhere(['activo' => 1]);
    }

    public function getHorarios(): ActiveQuery
    {
        return $this->hasMany(HorarioSemanal::class, ['id_negocio' => 'id_negocio'])
            ->orderBy(['dia_semana' => SORT_ASC, 'hora_apertura' => SORT_ASC]);
    }

    public function getRecursos(): ActiveQuery
    {
        return $this->hasMany(Recurso::class, ['id_negocio' => 'id_negocio']);
    }

    public function getEventos(): ActiveQuery
    {
        return $this->hasMany(Evento::class, ['id_negocio' => 'id_negocio'])
            ->orderBy(['fecha_inicio' => SORT_ASC]);
    }

    public function getAforoTotal(): int
    {
        return (int)$this->getRecursos()->where(['activo' => 1])->sum('capacidad');
    }

    public function getMotivoBloqueoEliminacion(): ?string
    {
        $servicios = (int)Yii::$app->db->createCommand(
            'SELECT COUNT(*) FROM {{%servicio}} WHERE id_negocio = :id',
            [':id' => $this->id_negocio]
        )->queryScalar();

        if ($servicios > 0) {
            return "No se puede eliminar la ubicación porque tiene {$servicios} servicio(s) asociado(s). Desactívela en su lugar.";
        }

        $reservas = (int)Yii::$app->db->createCommand(
            'SELECT COUNT(*) FROM {{%reserva}} WHERE id_negocio = :id AND estado IN (0, 1)',
            [':id' => $this->id_negocio]
        )->queryScalar();

        if ($reservas > 0) {
            return "No se puede eliminar la ubicación porque tiene {$reservas} reserva(s) pendiente(s) o confirmada(s).";
        }

        return null;
    }

    public static function getListaDesplegable(?int $idGestor = null): array
    {
        $q = static::find()->select(['nombre', 'id_negocio'])->indexBy('id_negocio')->orderBy(['nombre' => SORT_ASC]);
        if ($idGestor !== null) {
            $q->andWhere(['id_usuario_gestor' => $idGestor]);
        }
        return $q->column();
    }
}
