<?php

namespace app\models;

/**
 * Modelo de la tabla "incidencia" (avisos, notificaciones, recordatorios,
 * denuncias, consultas y bloqueos entre usuarios, negocios y moderación).
 *
 * @property int         $id_incidencia
 * @property string      $fecha_hora
 * @property string      $clase                       A|N|R|D|C|B
 * @property string      $texto
 * @property int|null    $id_usuario_origen           NULL si lo genera el sistema.
 * @property int|null    $id_usuario_destino          NULL si va a la cola de moderación.
 * @property int|null    $id_negocio
 * @property int|null    $id_reserva
 * @property int|null    $id_comentario
 * @property string|null $fecha_lectura
 * @property string|null $fecha_aceptacion_moderador
 *
 * @property-read Usuario|null    $usuarioOrigen
 * @property-read Usuario|null    $usuarioDestino
 * @property-read Negocio|null    $negocio
 * @property-read Reserva|null    $reserva
 * @property-read Comentario|null $comentario
 * @property-read bool            $esLeida
 */
class Incidencia extends \yii\db\ActiveRecord
{
  
  //Valores posibles del campo "clase".
  const CLASE_AVISO= 'A';
  const CLASE_NOTIFICACION= 'N';
  const CLASE_RECORDATORIO= 'R';
  const CLASE_DENUNCIA= 'D';
  const CLASE_CONSULTA= 'C';
  const CLASE_BLOQUEO= 'B';
  
  //--->>>
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //--->>>
  
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return '{{%incidencia}}';
  }
  
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['clase', 'texto'], 'required'],
      [['clase'], 'in', 'range'=>array_keys( self::listaClases())],
      [['texto'], 'string'],
      [['fecha_hora', 'fecha_lectura', 'fecha_aceptacion_moderador'], 'safe'],
      [['id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario'], 'integer'],
      
      [['id_usuario_origen', 'id_usuario_destino'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Usuario::class, 'targetAttribute'=>'id_usuario'],
      [['id_negocio'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Negocio::class, 'targetAttribute'=>'id_negocio'],
      [['id_reserva'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Reserva::class, 'targetAttribute'=>'id_reserva'],
      [['id_comentario'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Comentario::class, 'targetAttribute'=>'id_comentario'],
    ];
  }
  
  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id_incidencia'=>'Id',
      'fecha_hora'=>'Fecha y hora',
      'clase'=>'Clase',
      'texto'=>'Texto',
      'id_usuario_origen'=>'Emisor',
      'id_usuario_destino'=>'Destinatario',
      'id_negocio'=>'Negocio',
      'id_reserva'=>'Reserva',
      'id_comentario'=>'Comentario',
      'fecha_lectura'=>'Fecha de lectura',
      'fecha_aceptacion_moderador'=>'Resuelta por moderación',
    ];
  }
  
  //PENDIENTE: Método "scenarios" (opcional). No es necesario.
  //PENDIENTE: Método "find" (opcional). No es necesario personalizarlo.
  
  //<<<---
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //<<<---
  
  //--->>>
  // Listas de valores y datos calculados.
  //--->>>
  
  /**
   * Lista de clases de incidencia para usar en desplegables.
   * @return array [valor => etiqueta]
   */
  public static function listaClases()
  {
    return [
      self::CLASE_AVISO=>'Aviso',
      self::CLASE_NOTIFICACION=>'Notificación',
      self::CLASE_RECORDATORIO=>'Recordatorio',
      self::CLASE_DENUNCIA=>'Denuncia',
      self::CLASE_CONSULTA=>'Consulta',
      self::CLASE_BLOQUEO=>'Bloqueo',
    ];
  }
  
  /**
   * Etiqueta de la clase de la incidencia actual.
   * @return string
   */
  public function getClaseLabel()
  {
    return self::listaClases()[$this->clase] ?? $this->clase;
  }
  
  /**
   * Si el destinatario ya ha leído la incidencia.
   * @return bool
   */
  public function getEsLeida()
  {
    return $this->fecha_lectura !== null;
  }
  
  //<<<---
  // Listas de valores y datos calculados.
  //<<<---
  
  //--->>>
  // Acciones sobre la incidencia.
  //--->>>
  
  /**
   * Marca la incidencia como leída (si no lo estaba ya).
   * @return bool Si se ha guardado correctamente.
   */
  public function marcarLeida()
  {
    if ($this->esLeida) return true;
    
    $this->fecha_lectura= new \yii\db\Expression( 'NOW()');
    return $this->save( false, ['fecha_lectura']);
  }
  
  /**
   * Moderación: marca la incidencia como resuelta / aceptada.
   * @return bool Si se ha guardado correctamente.
   */
  public function aceptarModerador()
  {
    $this->fecha_aceptacion_moderador= new \yii\db\Expression( 'NOW()');
    return $this->save( false, ['fecha_aceptacion_moderador']);
  }
  
  //<<<---
  // Acciones sobre la incidencia.
  //<<<---
  
  //--->>>
  // Relaciones con otras tablas.
  //--->>>
  
  public function getUsuarioOrigen()
  {
    return $this->hasOne( Usuario::class, ['id_usuario'=>'id_usuario_origen']);
  }
  
  public function getUsuarioDestino()
  {
    return $this->hasOne( Usuario::class, ['id_usuario'=>'id_usuario_destino']);
  }
  
  public function getNegocio()
  {
    return $this->hasOne( Negocio::class, ['id_negocio'=>'id_negocio']);
  }
  
  public function getReserva()
  {
    return $this->hasOne( Reserva::class, ['id_reserva'=>'id_reserva']);
  }
  
  public function getComentario()
  {
    return $this->hasOne( Comentario::class, ['id_comentario'=>'id_comentario']);
  }
  
  //<<<---
  // Relaciones con otras tablas.
  //<<<---
  
}