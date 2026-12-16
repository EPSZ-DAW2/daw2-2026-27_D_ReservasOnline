<?php

namespace app\models;

/**
 * Modelo de la tabla "notificacion" (cola de confirmaciones y recordatorios
 * automáticos que se envían a los clientes).
 *
 * @property int         $id_notificacion
 * @property int         $id_usuario          Cliente que recibe la notificación.
 * @property int         $id_negocio          Negocio que origina la notificación.
 * @property string      $tipo                confirmacion_reserva|recordatorio_previo|cancelacion|modificacion
 * @property string      $asunto
 * @property string      $mensaje
 * @property string      $fecha_programada
 * @property string|null $fecha_envio
 * @property string      $estado              pendiente|enviada|fallida|cancelada
 * @property string      $fecha_creacion
 *
 * @property-read Usuario $usuario
 * @property-read Negocio $negocio
 */
class Notificacion extends \yii\db\ActiveRecord
{
  
  //Valores posibles del campo "tipo".
  const TIPO_CONFIRMACION= 'confirmacion_reserva';
  const TIPO_RECORDATORIO= 'recordatorio_previo';
  const TIPO_CANCELACION= 'cancelacion';
  const TIPO_MODIFICACION= 'modificacion';
  
  //Valores posibles del campo "estado".
  const ESTADO_PENDIENTE= 'pendiente';
  const ESTADO_ENVIADA= 'enviada';
  const ESTADO_FALLIDA= 'fallida';
  const ESTADO_CANCELADA= 'cancelada';
  
  //--->>>
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //--->>>
  
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return '{{%notificacion}}';
  }
  
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id_usuario', 'id_negocio', 'tipo', 'asunto', 'mensaje', 'fecha_programada'], 'required'],
      [['id_usuario', 'id_negocio'], 'integer'],
      [['tipo'], 'in', 'range'=>array_keys( self::listaTipos())],
      [['estado'], 'in', 'range'=>array_keys( self::listaEstados())],
      [['estado'], 'default', 'value'=>self::ESTADO_PENDIENTE],
      [['asunto'], 'string', 'max'=>180],
      [['mensaje'], 'string'],
      [['fecha_programada', 'fecha_envio', 'fecha_creacion'], 'safe'],
      
      [['id_usuario'], 'exist', 'targetClass'=>Usuario::class, 'targetAttribute'=>'id_usuario'],
      [['id_negocio'], 'exist', 'targetClass'=>Negocio::class, 'targetAttribute'=>'id_negocio'],
    ];
  }
  
  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id_notificacion'=>'Id',
      'id_usuario'=>'Cliente',
      'id_negocio'=>'Negocio',
      'tipo'=>'Tipo',
      'asunto'=>'Asunto',
      'mensaje'=>'Mensaje',
      'fecha_programada'=>'Envío programado',
      'fecha_envio'=>'Enviada el',
      'estado'=>'Estado',
      'fecha_creacion'=>'Creada el',
    ];
  }
  
  //PENDIENTE: Método "scenarios" (opcional). No es necesario.
  
  /**
   * {@inheritdoc}
   *
   * Consulta de las notificaciones pendientes cuyo momento de envío ya ha 
   * llegado. Pensada para el proceso (comando/cron) que envía los avisos:
   *   Notificacion::findPendientesDeEnvio()->all();
   */
  public static function findPendientesDeEnvio()
  {
    return static::find()
      ->where( ['estado'=>self::ESTADO_PENDIENTE])
      ->andWhere( ['<=', 'fecha_programada', new \yii\db\Expression( 'NOW()')])
      ->orderBy( 'fecha_programada');
  }
  
  //<<<---
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //<<<---
  
  //--->>>
  // Listas de valores y datos calculados.
  //--->>>
  
  /**
   * Lista de tipos de notificación para usar en desplegables.
   * @return array [valor => etiqueta]
   */
  public static function listaTipos()
  {
    return [
      self::TIPO_CONFIRMACION=>'Confirmación de reserva',
      self::TIPO_RECORDATORIO=>'Recordatorio previo',
      self::TIPO_CANCELACION=>'Cancelación',
      self::TIPO_MODIFICACION=>'Modificación',
    ];
  }
  
  /**
   * Lista de estados de envío para usar en desplegables.
   * @return array [valor => etiqueta]
   */
  public static function listaEstados()
  {
    return [
      self::ESTADO_PENDIENTE=>'Pendiente',
      self::ESTADO_ENVIADA=>'Enviada',
      self::ESTADO_FALLIDA=>'Fallida',
      self::ESTADO_CANCELADA=>'Cancelada',
    ];
  }
  
  public function getTipoLabel()
  {
    return self::listaTipos()[$this->tipo] ?? $this->tipo;
  }
  
  public function getEstadoLabel()
  {
    return self::listaEstados()[$this->estado] ?? $this->estado;
  }
  
  //<<<---
  // Listas de valores y datos calculados.
  //<<<---
  
  //--->>>
  // Acciones sobre la notificación.
  //--->>>
  
  /**
   * Marca la notificación como enviada, guardando el momento real del envío.
   * @return bool Si se ha guardado correctamente.
   */
  public function marcarEnviada()
  {
    $this->estado= self::ESTADO_ENVIADA;
    $this->fecha_envio= new \yii\db\Expression( 'NOW()');
    return $this->save( false, ['estado', 'fecha_envio']);
  }
  
  /**
   * Marca la notificación como fallida.
   * @return bool Si se ha guardado correctamente.
   */
  public function marcarFallida()
  {
    $this->estado= self::ESTADO_FALLIDA;
    return $this->save( false, ['estado']);
  }
  
  //<<<---
  // Acciones sobre la notificación.
  //<<<---
  
  //--->>>
  // Relaciones con otras tablas.
  //--->>>
  
  public function getUsuario()
  {
    return $this->hasOne( Usuario::class, ['id_usuario'=>'id_usuario']);
  }
  
  public function getNegocio()
  {
    return $this->hasOne( Negocio::class, ['id_negocio'=>'id_negocio']);
  }
  
  //<<<---
  // Relaciones con otras tablas.
  //<<<---
  
}