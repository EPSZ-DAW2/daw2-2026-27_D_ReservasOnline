<?php

namespace app\models;

/**
 * Modelo de la tabla "comentario" (reseñas, puntuaciones y respuestas
 * anidadas sobre los negocios).
 *
 * @property int         $id_comentario
 * @property int         $id_negocio
 * @property int|null    $id_reserva
 * @property int         $id_usuario
 * @property int|null    $id_comentario_padre    NULL si es un comentario raíz.
 * @property int|null    $puntuacion             1..5 (NULL si es una respuesta).
 * @property string      $texto
 * @property int         $num_denuncias
 * @property string|null $fecha_primera_denuncia
 * @property int         $bloqueado
 * @property string|null $motivo_bloqueo
 * @property string      $fecha_creacion
 *
 * @property-read Negocio         $negocio
 * @property-read Reserva|null    $reserva
 * @property-read Usuario         $usuario
 * @property-read Comentario|null $comentarioPadre
 * @property-read Comentario[]    $respuestas
 * @property-read bool            $esRespuesta
 */
class Comentario extends \yii\db\ActiveRecord
{
  
  //--->>>
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //--->>>
  
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return '{{%comentario}}';
  }
  
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id_negocio', 'id_usuario', 'texto'], 'required'],
      [['id_negocio', 'id_usuario', 'id_reserva', 'id_comentario_padre'], 'integer'],
      
      //Los comentarios raíz exigen puntuación; las respuestas no la llevan.
      [['puntuacion'], 'required',
        'when'=>function( $model) { return empty( $model->id_comentario_padre); },
        'whenClient'=>'function() { return false; }'],
      [['puntuacion'], 'integer', 'min'=>1, 'max'=>5],
      [['puntuacion'], 'default', 'value'=>null],
      
      [['texto'], 'string'],
      [['num_denuncias'], 'integer', 'min'=>0],
      [['num_denuncias'], 'default', 'value'=>0],
      [['bloqueado'], 'boolean'],
      [['bloqueado'], 'default', 'value'=>0],
      [['motivo_bloqueo'], 'string', 'max'=>255],
      [['fecha_primera_denuncia', 'fecha_creacion'], 'safe'],
      
      [['id_negocio'], 'exist', 'targetClass'=>Negocio::class, 'targetAttribute'=>'id_negocio'],
      [['id_usuario'], 'exist', 'targetClass'=>Usuario::class, 'targetAttribute'=>'id_usuario'],
      [['id_reserva'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Reserva::class, 'targetAttribute'=>'id_reserva'],
      [['id_comentario_padre'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>self::class, 'targetAttribute'=>'id_comentario'],
    ];
  }
  
  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id_comentario'=>'Id',
      'id_negocio'=>'Negocio',
      'id_reserva'=>'Reserva',
      'id_usuario'=>'Autor',
      'id_comentario_padre'=>'Responde a',
      'puntuacion'=>'Puntuación',
      'texto'=>'Comentario',
      'num_denuncias'=>'Denuncias',
      'fecha_primera_denuncia'=>'Primera denuncia',
      'bloqueado'=>'Bloqueado',
      'motivo_bloqueo'=>'Motivo del bloqueo',
      'fecha_creacion'=>'Publicado el',
    ];
  }
  
  //PENDIENTE: Método "scenarios" (opcional). No es necesario.
  
  /**
   * {@inheritdoc}
   *
   * Consulta de los comentarios visibles al público (no bloqueados):
   *   Comentario::findVisibles()->all();
   */
  public static function findVisibles()
  {
    return static::find()->where( ['bloqueado'=>0]);
  }
  
  //<<<---
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //<<<---
  
  //--->>>
  // Datos calculados.
  //--->>>
  
  /**
   * Si el comentario es una respuesta a otro comentario.
   * @return bool
   */
  public function getEsRespuesta()
  {
    return !empty( $this->id_comentario_padre);
  }
  
  //<<<---
  // Datos calculados.
  //<<<---
  
  //--->>>
  // Acciones sobre el comentario.
  //--->>>
  
  /**
   * Registra una denuncia sobre el comentario.
   *
   * Si se alcanza el número de denuncias indicado en la variable de
   * configuración "numero_denuncias_bloqueo", el comentario se bloquea.
   * El aviso a moderación (modelo "Incidencia") lo debe crear el controlador.
   *
   * @return bool Si se ha guardado correctamente.
   */
  public function denunciar()
  {
    $this->num_denuncias++;
    if ($this->fecha_primera_denuncia === null) {
      $this->fecha_primera_denuncia= new \yii\db\Expression( 'NOW()');
    }
    
    $limite= Configuracion::getInt( 'numero_denuncias_bloqueo', 5);
    if (!$this->bloqueado && $this->num_denuncias >= $limite) {
      $this->bloqueado= 1;
      $this->motivo_bloqueo= 'Bloqueado automáticamente por número de denuncias.';
    }
    
    return $this->save( false, ['num_denuncias', 'fecha_primera_denuncia', 'bloqueado', 'motivo_bloqueo']);
  }
  
  //<<<---
  // Acciones sobre el comentario.
  //<<<---
  
  //--->>>
  // Relaciones con otras tablas.
  //--->>>
  
  public function getNegocio()
  {
    return $this->hasOne( Negocio::class, ['id_negocio'=>'id_negocio']);
  }
  
  public function getReserva()
  {
    return $this->hasOne( Reserva::class, ['id_reserva'=>'id_reserva']);
  }
  
  public function getUsuario()
  {
    return $this->hasOne( Usuario::class, ['id_usuario'=>'id_usuario']);
  }
  
  public function getComentarioPadre()
  {
    return $this->hasOne( self::class, ['id_comentario'=>'id_comentario_padre']);
  }
  
  public function getRespuestas()
  {
    return $this->hasMany( self::class, ['id_comentario_padre'=>'id_comentario']);
  }
  
  //<<<---
  // Relaciones con otras tablas.
  //<<<---
  
}