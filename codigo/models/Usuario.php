<?php

namespace app\models;

//EPSZ-DAW2: Línea de aviso de configuración pendiente (ya configurado el modelo).
//throw new \Exception( 'Configura el modelo Usuario según el diseño del proyecto antes de poder hacer "login".');

/**
 * Modelo de la tabla "usuario".
 *
 * @property int         $id_usuario
 * @property string      $nombre
 * @property string|null $apellidos
 * @property string      $email
 * @property string|null $telefono
 * @property string      $fecha_creacion
 * @property string      $rol             'cliente' | 'gestor' | 'admin'
 * @property string      $password        Hash de la contraseña (nunca en claro).
 *
 * @property-read string         $nombreCompleto
 * @property-read Negocio[]      $negocios
 * @property-read Reserva[]      $reservas
 * @property-read Comentario[]   $comentarios
 * @property-read Seguimiento[]  $seguimientos
 * @property-read Notificacion[] $notificaciones
 * @property-read Incidencia[]   $incidenciasRecibidas
 * @property-read Incidencia[]   $incidenciasEnviadas
 */
class Usuario extends \yii\db\ActiveRecord
  implements \yii\web\IdentityInterface
{
  
  //Valores posibles del campo "rol".
  const ROL_CLIENTE= 'cliente';
  const ROL_GESTOR= 'gestor';
  const ROL_PATROCINADOR = 'patrocinador';
  const ROL_ADMIN= 'admin';

  //Atributos para almacenar el control de cambio de la posible contraseña.
  public $password1;
  public $password2;

  public function esCliente()
  {
      return $this->rol === self::ROL_CLIENTE;
  }

  public function esGestor()
  {
      return $this->rol === self::ROL_GESTOR;
  }

  public function esPatrocinador()
  {
      return $this->rol === self::ROL_PATROCINADOR;
  }

  public function esAdministrador()
  {
      return $this->rol === self::ROL_ADMIN;
  }
  
  //--->>>
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //--->>>
  
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return '{{%usuario}}';
  }
  
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['nombre', 'email', 'rol'], 'required'],
      [['nombre'], 'string', 'max'=>100],
      [['apellidos'], 'string', 'max'=>255],
      [['email'], 'string', 'max'=>150],
      [['email'], 'email'],
      [['email'], 'unique'],
      [['telefono'], 'string', 'max'=>25],
      [['rol'], 'in', 'range'=>array_keys( self::listaRoles())],
      
      //La contraseña es obligatoria sólo al crear el usuario.
      //En la edición, si se deja vacía, no se cambia.
      [['password1', 'password2'], 'required',
        'when'=>function( $model) { return $model->isNewRecord; },
        'whenClient'=>'function() { return false; }'],
      [['password1'], 'string', 'min'=>6],
      [['password2'], 'compare', 'compareAttribute'=>'password1',
        'skipOnEmpty'=>false,
        'when'=>function( $model) { return !empty( $model->password1); },
        'whenClient'=>'function() { return false; }'],
    ];
  }
  
  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id_usuario'=>'Id',
      'nombre'=>'Nombre',
      'apellidos'=>'Apellidos',
      'email'=>'Correo electrónico',
      'telefono'=>'Teléfono',
      'fecha_creacion'=>'Fecha de alta',
      'rol'=>'Rol',
      'password'=>'Contraseña',
      'password1'=>'Contraseña',
      'password2'=>'Repetir contraseña',
    ];
  }
  
  //PENDIENTE: Método "scenarios" (opcional). No se usa, se controla con "isNewRecord".
  //PENDIENTE: Método "find" (opcional). No es necesario personalizarlo.
  
  /**
   * {@inheritdoc}
   *
   * Si se ha escrito una contraseña nueva, se almacena su "hash".
   */
  public function beforeSave( $insert)
  {
    if (!parent::beforeSave( $insert)) return false;
    
    if (!empty( $this->password1)) {
      $this->password= \Yii::$app->security->generatePasswordHash( $this->password1);
    }
    
    return true;
  }
  
  //<<<---
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //<<<---
  
  //--->>>
  // Listas de valores y datos calculados.
  //--->>>
  
  /**
   * Lista de roles disponibles para usar en desplegables.
   * @return array [valor => etiqueta]
   */
  public static function listaRoles()
  {
    return [
      self::ROL_CLIENTE=>'Cliente',
      self::ROL_GESTOR=>'Gestor de negocio',
      self::ROL_ADMIN=>'Administrador',
      self::ROL_PATROCINADOR=>'Patrocinador',
    ];
  }
  
  /**
   * Etiqueta del rol del usuario actual.
   * @return string
   */
  public function getRolLabel()
  {
    return self::listaRoles()[$this->rol] ?? $this->rol;
  }
  
  /**
   * Nombre y apellidos juntos.
   * @return string
   */
  public function getNombreCompleto()
  {
    return trim( $this->nombre.' '.$this->apellidos);
  }
  
  //<<<---
  // Listas de valores y datos calculados.
  //<<<---
  
  //--->>>
  // Relaciones con otras tablas.
  //--->>>
  
  public function getNegocios()
  {
    return $this->hasMany( Negocio::class, ['id_usuario_gestor'=>'id_usuario']);
  }
  
  public function getReservas()
  {
    return $this->hasMany( Reserva::class, ['id_usuario'=>'id_usuario']);
  }
  
  public function getComentarios()
  {
    return $this->hasMany( Comentario::class, ['id_usuario'=>'id_usuario']);
  }
  
  public function getSeguimientos()
  {
    return $this->hasMany( Seguimiento::class, ['id_usuario'=>'id_usuario']);
  }
  
  public function getNotificaciones()
  {
    return $this->hasMany( Notificacion::class, ['id_usuario'=>'id_usuario']);
  }
  
  public function getIncidenciasRecibidas()
  {
    return $this->hasMany( Incidencia::class, ['id_usuario_destino'=>'id_usuario']);
  }
  
  public function getIncidenciasEnviadas()
  {
    return $this->hasMany( Incidencia::class, ['id_usuario_origen'=>'id_usuario']);
  }
  
  //<<<---
  // Relaciones con otras tablas.
  //<<<---
  
  //--->>>
  // Métodos necesarios para cumplir con el "IdentityInterface".
  //--->>>
  
  /**
   * {@inheritdoc}
   */
  public static function findIdentity( $id)
  {
    $model= null;
    
    //Carga de un "Usuario" por su clave primaria.
    if (!empty( $id)) $model= static::findOne( $id);
    
    return $model;
  }
  
  /**
   * {@inheritdoc}
   */
  public static function findIdentityByAccessToken( $token, $type = null)
  {
    $model= null;
    
    //La tabla "usuario" no tiene campo "token" de acceso, por lo que
    //no se admite el acceso por este sistema (servicios web).
    
    return $model;
  }
  
  /**
   * {@inheritdoc}
   */
  public function getId()
  {
    return $this->id_usuario;
  }
  
  /**
   * {@inheritdoc}
   */
  public function getAuthKey()
  {
    //La tabla no tiene campo de clave de autorización, se genera en función
    //de la clave primaria y de la contraseña (si ésta cambia, se invalidan
    //los accesos automáticos "recordarme" anteriores).
    return sha1( $this->id_usuario.'|'.$this->password);
  }
  
  /**
   * {@inheritdoc}
   */
  public function validateAuthKey( $authKey)
  {
    return $this->getAuthKey() === $authKey;
  }
  
  //<<<---
  // Métodos necesarios para cumplir con el "IdentityInterface".
  //<<<---
  
  /**
   * Buscar un modelo "Usuario" por su nombre de usuario o el típico campo
   * "login" o "email" o similar.
   *
   * Este método no pertenece al "IdentityInterface", se introduce para 
   * delegar el sistema de "login" al "LoginForm".
   *
   * @param string $username
   * @return static|null
   */
  public static function findByUsername( $username)
  {
    $model= null;
    
    //Se utiliza el campo "email" como "login" de usuario.
    //No hay campos de usuario activo o bloqueado en la tabla.
    if (!empty( $username)) $model= static::findOne([
        'email'=>$username
    ]);
    
    return $model;
  }

  /**
   * Validar la contraseña recibida con la que contiene la instancia actual
   * del modelo de usuario.
   *
   * Este método no pertenece al "IdentityInterface", se introduce para 
   * delegar el sistema de "login" al "LoginForm".
   *
   * @param string $password password a validar
   * @return bool Si la clave es válida para el usuario actual.
   */
  public function validatePassword( $password)
  {
    //Contraseña almacenada con el sistema "Security" de Yii2 (bcrypt).
    if (str_starts_with( (string)$this->password, '$2y$')) {
      return \Yii::$app->security->validatePassword( $password, $this->password);
    }
    
    //*** TEMPORAL: los datos de ejemplo del SQL tienen la contraseña en texto
    //plano. ELIMINAR este bloque cuando se sustituyan por "hashes".
    return hash_equals( (string)$this->password, (string)$password);
  }
  
}