<?php

namespace app\models;

use yii\db\Expression;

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

  public const SCENARIO_ADMIN = 'admin';
  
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

  public function scenarios()
  {
      $scenarios = parent::scenarios();
      $todos = $scenarios[self::SCENARIO_DEFAULT];

      $scenarios[self::SCENARIO_ADMIN] = array_map(
          fn($attr) => $attr === 'fecha_hora' ? "!$attr" : $attr,
          $todos
      );

      $protegidos = [
          'fecha_hora', 'id_usuario_origen', 'id_usuario_destino',
          'fecha_lectura', 'fecha_aceptacion_moderador',
      ];
      $scenarios[self::SCENARIO_DEFAULT] = array_map(
          fn($attr) => in_array($attr, $protegidos, true) ? "!$attr" : $attr,
          $todos
      );

      return $scenarios;
  }
  
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [array_merge(['texto', 'fecha_hora', 'fecha_lectura', 'fecha_aceptacion_moderador'], 
                    ['id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario']),'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
      [['id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario'], 'filter', 'skipOnEmpty' => true, 'skipOnArray' => true,
          'filter' => fn($v) => ($v === '0' || $v === 0) ? null : $v],
      [array_merge(['id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario'], ['fecha_lectura', 'fecha_aceptacion_moderador']), 'default', 'value' => null],

      ['fecha_hora', 'filter', 'skipOnEmpty' => false, 'skipOnArray' => true,
        'filter' => fn($v) => ($v === null || $v === '')
            ? ($this->isNewRecord ? date('Y-m-d H:i:s') : $this->getOldAttribute('fecha_hora'))
            : $v,
      ],
      [['fecha_lectura', 'fecha_aceptacion_moderador'], 'filter',
          'filter' => [Evento::class, 'normalizarFechaHora'],
          'skipOnEmpty' => true, 'skipOnArray' => true],

      [['clase', 'texto'], 'required'],
      [['clase'], 'in', 'range' => array_keys(self::listaClases()), 'strict' => true],
      [['texto'], 'string'],
      [['fecha_hora', 'fecha_lectura', 'fecha_aceptacion_moderador'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
      [['id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario'], 'integer'],

      [['id_usuario_origen', 'id_usuario_destino'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
          'targetClass' => Usuario::class, 'targetAttribute' => 'id_usuario'],
      [['id_negocio'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
          'targetClass' => Negocio::class, 'targetAttribute' => 'id_negocio'],
      [['id_reserva'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
          'targetClass' => Reserva::class, 'targetAttribute' => 'id_reserva'],
      [['id_comentario'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
          'targetClass' => Comentario::class, 'targetAttribute' => 'id_comentario'],
    ];
  }

  public function beforeSave($insert)
  {
      if (!parent::beforeSave($insert)) {
          return false;
      }

      if ($insert && empty($this->fecha_hora)) {
          $this->fecha_hora = date('Y-m-d H:i:s');
      }

      return true;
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
  public function marcarLeida(): bool
  {
      if ($this->isNewRecord) {
          return false;
      }
      if ($this->esLeida) {
          return true;
      }

      static::updateAll(
          ['fecha_lectura' => new Expression('NOW()')],
          ['id_incidencia' => $this->id_incidencia, 'fecha_lectura' => null]
      );

      return $this->refresh() && $this->fecha_lectura !== null;
  }
  
  /**
   * Moderación: marca la incidencia como resuelta / aceptada.
   * @return bool Si se ha guardado correctamente.
   */
  public function aceptarModerador(): bool
  {
      if ($this->isNewRecord) {
          return false;
      }
      if ($this->fecha_aceptacion_moderador !== null) {
          return true;
      }

      static::updateAll(
          ['fecha_aceptacion_moderador' => new Expression('NOW()')],
          ['id_incidencia' => $this->id_incidencia, 'fecha_aceptacion_moderador' => null]
      );

      return $this->refresh() && $this->fecha_aceptacion_moderador !== null;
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