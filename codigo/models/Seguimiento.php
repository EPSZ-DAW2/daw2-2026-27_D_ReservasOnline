<?php

namespace app\models;

/**
 * Modelo de la tabla "seguimiento" (un usuario sigue las novedades de un
 * negocio, de un sector o de un evento).
 *
 * @property int         $id_seguimiento
 * @property int         $id_usuario
 * @property int|null    $id_negocio
 * @property int|null    $id_sector
 * @property int|null    $id_evento
 * @property string      $fecha_hora
 *
 * @property-read Usuario      $usuario
 * @property-read Negocio|null $negocio
 * @property-read Sector|null  $sector
 * @property-read Evento|null  $evento
 * @property-read string       $objetivoTexto
 */
class Seguimiento extends \yii\db\ActiveRecord
{
  
  //--->>>
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //--->>>
  
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return '{{%seguimiento}}';
  }
  
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id_usuario'], 'required'],
      [['id_usuario', 'id_negocio', 'id_sector', 'id_evento'], 'integer'],
      [['fecha_hora'], 'safe'],
      
      //Se debe seguir exactamente un elemento: negocio, sector o evento.
      [['id_negocio'], 'validarUnObjetivo', 'skipOnEmpty'=>false],
      
      [['id_usuario'], 'exist', 'targetClass'=>Usuario::class, 'targetAttribute'=>'id_usuario'],
      [['id_negocio'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Negocio::class, 'targetAttribute'=>'id_negocio'],
      [['id_sector'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Sector::class, 'targetAttribute'=>'id_sector'],
      [['id_evento'], 'exist', 'skipOnEmpty'=>true,
        'targetClass'=>Evento::class, 'targetAttribute'=>'id_evento'],
      
      //No se puede seguir dos veces lo mismo.
      [['id_usuario'], 'validarNoDuplicado'],
    ];
  }
  
  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id_seguimiento'=>'Id',
      'id_usuario'=>'Usuario',
      'id_negocio'=>'Negocio',
      'id_sector'=>'Sector',
      'id_evento'=>'Evento',
      'fecha_hora'=>'Siguiendo desde',
    ];
  }
  
  //PENDIENTE: Método "scenarios" (opcional). No es necesario.
  //PENDIENTE: Método "find" (opcional). No es necesario personalizarlo.
  
  //<<<---
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //<<<---
  
  //--->>>
  // Validaciones propias.
  //--->>>
  
  /**
   * Validación: debe indicarse uno y sólo uno de "id_negocio", "id_sector"
   * e "id_evento".
   */
  public function validarUnObjetivo( $attribute, $params)
  {
    $total= (int)!empty( $this->id_negocio)
          + (int)!empty( $this->id_sector)
          + (int)!empty( $this->id_evento);
    
    if ($total !== 1) {
      $this->addError( $attribute, 'Debes indicar un único elemento a seguir: negocio, sector o evento.');
    }
  }
  
  /**
   * Validación: el usuario no puede seguir dos veces el mismo elemento.
   */
  public function validarNoDuplicado( $attribute, $params)
  {
    $existe= static::find()
      ->where([
        'id_usuario'=>$this->id_usuario,
        'id_negocio'=>$this->id_negocio ?: null,
        'id_sector'=>$this->id_sector ?: null,
        'id_evento'=>$this->id_evento ?: null,
      ])
      ->andFilterWhere( ['<>', 'id_seguimiento', $this->id_seguimiento])
      ->exists();
    
    if ($existe) $this->addError( $attribute, 'Ya estás siguiendo este elemento.');
  }
  
  //<<<---
  // Validaciones propias.
  //<<<---
  
  //--->>>
  // Datos calculados.
  //--->>>
  
  /**
   * Texto descriptivo del elemento seguido (para listados).
   * @return string
   */
  public function getObjetivoTexto()
  {
    if ($this->id_negocio) return 'Negocio: '.($this->negocio->nombre ?? $this->id_negocio);
    if ($this->id_sector) return 'Sector: '.($this->sector->nombre ?? $this->id_sector);
    if ($this->id_evento) return 'Evento: '.($this->evento->titulo ?? $this->id_evento);
    return '';
  }
  
  //<<<---
  // Datos calculados.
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
  
  public function getSector()
  {
    return $this->hasOne( Sector::class, ['id_sector'=>'id_sector']);
  }
  
  public function getEvento()
  {
    return $this->hasOne( Evento::class, ['id_evento'=>'id_evento']);
  }
  
  //<<<---
  // Relaciones con otras tablas.
  //<<<---
  
}