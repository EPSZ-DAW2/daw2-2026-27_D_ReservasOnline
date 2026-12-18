<?php

namespace app\models;

use Yii;
use yii\helpers\Inflector;


/**
 * This is the model class for table "negocio".
 *
 * @property int $id_negocio
 * @property int $id_usuario_gestor
 * @property int $id_sector
 * @property string $nombre
 * @property string $slug
 * @property string|null $descripcion
 * @property string $direccion
 * @property string $ciudad
 * @property string|null $codigo_postal
 * @property string|null $telefono
 * @property string|null $email_contacto
 * @property int $margen_cancelacion Horas mínimas de antelación para reembolso de fianza
 * @property int $activo
 * @property string $fecha_creacion
 *
 * @property Anuncio[] $anuncios
 * @property Comentario[] $comentarios
 * @property Etiqueta[] $etiquetas
 * @property Evento[] $eventos
 * @property ExcepcionCalendario[] $excepcionCalendarios
 * @property HorarioSemanal[] $horarioSemanales
 * @property Incidencia[] $incidencias
 * @property ListaEspera[] $listaEspera
 * @property Notificacion[] $notificaciones
 * @property Recurso[] $recursos
 * @property Reserva[] $reservas
 * @property Sector $sector
 * @property Seguimiento[] $seguimientos
 * @property Servicio[] $servicios
 * @property Usuario $usuarioGestor
 */
class Negocio extends \yii\db\ActiveRecord
{

    public const INACTIVO = 0;
    public const ACTIVO = 1;

    public const SCENARIO_ADMIN = 'admin';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'negocio';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $todos = $scenarios[self::SCENARIO_DEFAULT];

        $scenarios[self::SCENARIO_ADMIN] = $todos;

        $protegidos = ['id_usuario_gestor', 'activo'];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(
            fn($attr) => in_array($attr, $protegidos, true) ? "!$attr" : $attr,
            $todos
        );

        return $scenarios;
    }

    public function beforeValidate()
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        if (!is_array($this->slug) && !is_array($this->nombre)) {
            $slug = trim((string) $this->slug);
            $nombre = trim((string) $this->nombre);
            if ($slug === '' && $nombre !== '') {
                $this->slug = $this->generarSlugUnico($nombre);
            }
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre', 'slug', 'descripcion', 'direccion', 'ciudad', 'codigo_postal', 'telefono', 'email_contacto'],
                'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['descripcion', 'codigo_postal', 'telefono', 'email_contacto'], 'default', 'value' => null],
            [['margen_cancelacion'], 'default', 'value' => 24],
            [['activo'], 'default', 'value' => self::ACTIVO],

            [['id_usuario_gestor', 'id_sector', 'nombre', 'slug', 'direccion', 'ciudad'], 'required'],
            [['id_usuario_gestor', 'id_sector'], 'integer'],
            [['margen_cancelacion'], 'integer', 'min' => 0],
            [['activo'], 'boolean'],
            [['descripcion'], 'string'],
            [['nombre', 'email_contacto'], 'string', 'max' => 150],
            [['email_contacto'], 'email'],
            [['slug'], 'string', 'max' => 170],
            [['direccion'], 'string', 'max' => 255],
            [['ciudad'], 'string', 'max' => 100],
            [['codigo_postal'], 'string', 'max' => 15],
            [['telefono'], 'string', 'max' => 25],
            [['slug'], 'unique'],
            [['id_usuario_gestor'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['id_usuario_gestor' => 'id_usuario']],
            [['id_sector'], 'exist', 'skipOnError' => true, 'targetClass' => Sector::class, 'targetAttribute' => ['id_sector' => 'id_sector']],
        ];
    }

    protected function generarSlugUnico(string $nombre): string
    {
        $base = Inflector::slug($nombre);
        if ($base === '') {
            $base = 'negocio';
        }
        $base = substr($base, 0, 160);
        $slug = $base;
        $contador = 2;

        while (true) {
            $query = static::find()->where(['slug' => $slug]);
            if (!$this->isNewRecord) {
                $query->andWhere(['!=', 'id_negocio', $this->id_negocio]);
            }
            if (!$query->exists()) {
                return $slug;
            }
            $sufijo = '-' . $contador;
            $slug = substr($base, 0, 170 - strlen($sufijo)) . $sufijo;
            $contador++;
        }
    }

    public function isActivo(): bool
    {
        return (int) $this->activo === self::ACTIVO;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_negocio' => Yii::t('app', 'Negocio'),
            'id_usuario_gestor' => Yii::t('app', 'Usuario Gestor'),
            'id_sector' => Yii::t('app', 'Sector'),
            'nombre' => Yii::t('app', 'Nombre'),
            'slug' => Yii::t('app', 'Slug'),
            'descripcion' => Yii::t('app', 'Descripción'),
            'direccion' => Yii::t('app', 'Dirección'),
            'ciudad' => Yii::t('app', 'Ciudad'),
            'codigo_postal' => Yii::t('app', 'Código Postal'),
            'telefono' => Yii::t('app', 'Teléfono'),
            'email_contacto' => Yii::t('app', 'Email Contacto'),
            'margen_cancelacion' => Yii::t('app', 'Margen Cancelación'),
            'activo' => Yii::t('app', 'Activo'),
            'fecha_creacion' => Yii::t('app', 'Fecha Creación'),
        ];
    }

    /**
     * Gets query for [[Anuncios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAnuncios()
    {
        return $this->hasMany(Anuncio::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Comentarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getComentarios()
    {
        return $this->hasMany(Comentario::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Etiquetas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEtiquetas()
    {
        return $this->hasMany(Etiqueta::class, ['id_etiqueta' => 'id_etiqueta'])->viaTable('negocio_etiqueta', ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Eventos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEventos()
    {
        return $this->hasMany(Evento::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[ExcepcionCalendarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getExcepcionCalendarios()
    {
        return $this->hasMany(ExcepcionCalendario::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[HorarioSemanales]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getHorarioSemanales()
    {
        return $this->hasMany(HorarioSemanal::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Incidencias]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIncidencias()
    {
        return $this->hasMany(Incidencia::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[ListaEspera]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getListaEspera()
    {
        return $this->hasMany(ListaEspera::class, ['id_negocio' => 'id_negocio']);
    }


    /**
     * Gets query for [[Notificaciones]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getNotificaciones()
    {
        return $this->hasMany(Notificacion::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Recursos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRecursos()
    {
        return $this->hasMany(Recurso::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Reservas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getReservas()
    {
        return $this->hasMany(Reserva::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Sector]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSector()
    {
        return $this->hasOne(Sector::class, ['id_sector' => 'id_sector']);
    }

    /**
     * Gets query for [[Seguimientos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeguimientos()
    {
        return $this->hasMany(Seguimiento::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Servicios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getServicios()
    {
        return $this->hasMany(Servicio::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[UsuarioGestor]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuarioGestor()
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'id_usuario_gestor']);
    }

}
