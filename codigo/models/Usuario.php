<?php

namespace app\models;

use Yii;

/**
 * Modelo de la tabla "usuario".
 *
 * @property int         $id_usuario
 * @property string      $nombre
 * @property string|null $apellidos
 * @property string      $username        Nombre de usuario (único). Sirve también para iniciar sesión.
 * @property string      $email
 * @property string|null $telefono
 * @property string      $fecha_creacion
 * @property string      $rol             'cliente' | 'gestor' | 'patrocinador' | 'admin'
 * @property string      $password        Hash de la contraseña (nunca en claro).
 *
 * @property-read string             $nombreCompleto
 * @property-read Patrocinador|null  $patrocinador
 * @property-read Negocio[]          $negocios
 * @property-read Reserva[]          $reservas
 * @property-read Comentario[]       $comentarios
 * @property-read Seguimiento[]      $seguimientos
 * @property-read Notificacion[]     $notificaciones
 * @property-read Incidencia[]       $incidenciasRecibidas
 * @property-read Incidencia[]       $incidenciasEnviadas
 * @property-read AsistenteEvento[]  $asistentesEvento
 * @property-read ListaEspera[]      $listasEspera
 */

class Usuario extends \yii\db\ActiveRecord implements \yii\web\IdentityInterface
{
    public const ROL_CLIENTE = 'cliente';
    public const ROL_GESTOR = 'gestor';
    public const ROL_PATROCINADOR = 'patrocinador';
    public const ROL_ADMIN = 'admin';

    public const SCENARIO_PERFIL = 'perfil';
    public const SCENARIO_REGISTRO = 'registro';

    // Atributos para almacenar el control de cambio de la posible contraseña.
    public $password1;
    public $password2;

    public function esCliente(): bool
    {
        return $this->rol === self::ROL_CLIENTE;
    }

    public function esGestor(): bool
    {
        return $this->rol === self::ROL_GESTOR;
    }

    public function esPatrocinador(): bool
    {
        return $this->rol === self::ROL_PATROCINADOR;
    }

    public function esAdministrador(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    public static function tableName()
    {
        return '{{%usuario}}';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        // En perfil y registro público 'rol' se sigue validando, pero no se asigna masivamente
        $sinRol = array_map(
            fn($attr) => $attr === 'rol' ? '!rol' : $attr,
            $scenarios[self::SCENARIO_DEFAULT]
        );
        $scenarios[self::SCENARIO_PERFIL] = $sinRol;
        $scenarios[self::SCENARIO_REGISTRO] = $sinRol;

        return $scenarios;
    }

    public function fields()
    {
        $fields = parent::fields();
        unset($fields['password']);
        return $fields;
    }

    public function rules()
    {
        return [
            [['username', 'nombre', 'apellidos', 'email', 'telefono', 'rol'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['apellidos', 'telefono'], 'default', 'value' => null],
            ['email', 'filter',
                'filter' => fn($v) => mb_strtolower($v, 'UTF-8'),
                'skipOnEmpty' => true,
                'skipOnArray' => true,
            ],

            [['username', 'nombre', 'email', 'rol'], 'required'],
            [['nombre'], 'string', 'max' => 100],

            // Nombre de usuario: único, sin espacios ni "@" (así no se confunde con un correo).
            [['username'], 'string', 'min' => 3, 'max' => 50],
            [['username'], 'match', 'pattern' => '/^[A-Za-z0-9_.-]+$/',
                'message' => Yii::t('app', 'Sólo letras, números, punto, guion y guion bajo (sin espacios ni @).'),
            ],
            [['username'], 'unique'],

            [['apellidos'], 'string', 'max' => 255],
            [['email'], 'string', 'max' => 150],
            [['email'], 'email'],
            [['email'], 'unique'],
            [['telefono'], 'string', 'max' => 25],
            [['telefono'], 'match', 'pattern' => '/^\+?[0-9][0-9 ()\-]{5,23}$/',
                'message' => Yii::t('app', 'Introduce un teléfono válido (sólo números, espacios, guiones y un "+" inicial opcional).'),
            ],
            // El teléfono es obligatorio al crear un usuario (registro o alta por el administrador).
            [['telefono'], 'required',
                'when' => fn($model) => $model->isNewRecord,
                'whenClient' => 'function() { return false; }',
            ],
            [['rol'], 'in', 'range' => array_keys(self::listaRoles()), 'strict' => true],

            [['password1', 'password2'], 'required',
                'when' => fn($model) => $model->isNewRecord,
                'whenClient' => 'function() { return false; }',
            ],
            [['password1'], 'string', 'min' => 6, 'max' => 72],
            ['password1', function ($attribute) {
                if (is_string($this->$attribute) && trim($this->$attribute) === '') {
                    $this->addError($attribute, Yii::t('app', 'La contraseña no puede consistir solo en espacios.'));
                }
            }, 'skipOnEmpty' => true, 'skipOnError' => true],
            [['password2'], 'compare',
                'compareAttribute' => 'password1',
                'skipOnEmpty' => false,
                'when' => fn($model) =>
                    (!is_array($model->password1) && $model->password1 !== null && $model->password1 !== '')
                    || (!is_array($model->password2) && $model->password2 !== null && $model->password2 !== ''),
                'whenClient' => 'function() { return false; }',
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id_usuario' => 'Id',
            'username' => 'Nombre de usuario',
            'nombre' => 'Nombre',
            'apellidos' => 'Apellidos',
            'email' => 'Correo electrónico',
            'telefono' => 'Teléfono',
            'fecha_creacion' => 'Fecha de alta',
            'rol' => 'Rol',
            'password' => 'Contraseña',
            'password1' => 'Contraseña',
            'password2' => 'Repetir contraseña',
        ];
    }

    public function beforeValidate()
    {
        // Registro público: el rol SIEMPRE es "cliente", se pida lo que se pida en el formulario.
        if ($this->scenario === self::SCENARIO_REGISTRO) {
            $this->rol = self::ROL_CLIENTE;
        }

        // "nombre" es obligatorio en la BD: si no se ha indicado, se usa el nombre de usuario.
        if (
            ($this->nombre === null || (is_string($this->nombre) && trim($this->nombre) === ''))
            && is_string($this->username) && trim($this->username) !== ''
        ) {
            $this->nombre = trim($this->username);
        }

        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if (is_string($this->password1) && $this->password1 !== '') {
            $this->password = Yii::$app->security->generatePasswordHash($this->password1);
        }

        return true;
    }
    
    public static function listaRoles(): array
    {
        return [
            self::ROL_CLIENTE => 'Cliente',
            self::ROL_GESTOR => 'Gestor de negocio',
            self::ROL_PATROCINADOR => 'Patrocinador',
            self::ROL_ADMIN => 'Administrador',
        ];
    }

    public function getRolLabel(): string
    {
        return self::listaRoles()[$this->rol] ?? $this->rol;
    }

    public function getNombreCompleto(): string
    {
        return trim($this->nombre . ' ' . $this->apellidos);
    }

    // --- Relaciones ---

    public function getPatrocinador()
    {
        return $this->hasOne(Patrocinador::class, ['id_patrocinador' => 'id_usuario']);
    }

    public function getNegocios()
    {
        return $this->hasMany(Negocio::class, ['id_usuario_gestor' => 'id_usuario']);
    }

    public function getReservas()
    {
        return $this->hasMany(Reserva::class, ['id_usuario' => 'id_usuario']);
    }

    public function getComentarios()
    {
        return $this->hasMany(Comentario::class, ['id_usuario' => 'id_usuario']);
    }

    public function getSeguimientos()
    {
        return $this->hasMany(Seguimiento::class, ['id_usuario' => 'id_usuario']);
    }

    public function getNotificaciones()
    {
        return $this->hasMany(Notificacion::class, ['id_usuario' => 'id_usuario']);
    }

    public function getIncidenciasRecibidas()
    {
        return $this->hasMany(Incidencia::class, ['id_usuario_destino' => 'id_usuario']);
    }

    public function getIncidenciasEnviadas()
    {
        return $this->hasMany(Incidencia::class, ['id_usuario_origen' => 'id_usuario']);
    }

    public function getAsistentesEvento()
    {
        return $this->hasMany(AsistenteEvento::class, ['id_usuario' => 'id_usuario']);
    }

    public function getListasEspera()
    {
        return $this->hasMany(ListaEspera::class, ['id_usuario' => 'id_usuario']);
    }

    // --- IdentityInterface ---

    public static function findIdentity($id)
    {
        $filtrado = is_array($id) ? false : filter_var($id, FILTER_VALIDATE_INT);
        return ($filtrado !== false && $filtrado > 0) ? static::findOne($filtrado) : null;
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return null;
    }

    public function getId()
    {
        return $this->id_usuario;
    }

    public function getAuthKey()
    {
        return hash('sha256', $this->id_usuario . '|' . $this->password);
    }

    public function validateAuthKey($authKey)
    {
        return is_string($authKey) && hash_equals($this->getAuthKey(), $authKey);
    }

    // --- Login ---

    public static function findByUsername($username)
    {
        if (!is_string($username)) {
            return null;
        }
        $dato = trim($username);
        if ($dato === '') {
            return null;
        }

        // Se puede entrar con el correo electrónico o con el nombre de usuario.
        $usuario = static::findOne(['email' => mb_strtolower($dato, 'UTF-8')]);

        return $usuario ?? static::findOne(['username' => $dato]);
    }

    public function validatePassword($password): bool
    {
        if (!is_string($password) || $password === '') {
            return false;
        }

        $hash = (string) $this->password;
        if ($hash === '') {
            return false;
        }

        if (preg_match('/^\$2[axy]\$\d{2}\$/', $hash) === 1) {
            return Yii::$app->security->validatePassword($password, $hash);
        }

        // TEMPORAL: compatibilidad con datos de ejemplo en texto plano mientras se migran a bcrypt.
        // ELIMINAR este retorno (y devolver false) cuando todos los usuarios del SQL tengan hash bcrypt.
        return hash_equals($hash, $password);
    }
}