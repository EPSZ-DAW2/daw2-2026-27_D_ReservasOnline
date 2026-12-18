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
      [array_merge(['id_negocio', 'id_sector', 'id_evento'], ['fecha_hora']), 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
      [['id_negocio', 'id_sector', 'id_evento'], 'filter', 'skipOnEmpty' => true, 'skipOnArray' => true,
        'filter' => fn($v) => ($v === '0' || $v === 0) ? null : $v],
      [array_merge(['id_negocio', 'id_sector', 'id_evento'], ['fecha_hora']), 'default', 'value' => null],
      ['fecha_hora', 'filter', 'skipOnEmpty' => false, 'skipOnArray' => true,
        'filter' => fn($v) => ($v === null || $v === '')
          ? ($this->isNewRecord ? date('Y-m-d H:i:s') : $this->getOldAttribute('fecha_hora'))
          : $v],

      [['id_usuario'], 'required'],
      [['id_usuario', 'id_negocio', 'id_sector', 'id_evento'], 'integer'],
      [['fecha_hora'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],

      // Se debe seguir exactamente un elemento: negocio, sector o evento.
      [['id_negocio'], 'validarUnObjetivo', 'skipOnEmpty' => false],

      [['id_usuario'], 'exist', 'skipOnError' => true,
        'targetClass' => Usuario::class, 'targetAttribute' => 'id_usuario'],
      [['id_negocio'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
        'targetClass' => Negocio::class, 'targetAttribute' => 'id_negocio'],
      [['id_sector'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
        'targetClass' => Sector::class, 'targetAttribute' => 'id_sector'],
      [['id_evento'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
        'targetClass' => Evento::class, 'targetAttribute' => 'id_evento'],

      // No se puede seguir dos veces lo mismo.
      [['id_usuario'], 'validarNoDuplicado', 'skipOnError' => true],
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
  public function validarUnObjetivo($attribute): void
  {
    if ($this->hasErrors('id_negocio') || $this->hasErrors('id_sector') || $this->hasErrors('id_evento')) {
      return;
    }

    $total = (int) !empty($this->id_negocio)
      + (int) !empty($this->id_sector)
      + (int) !empty($this->id_evento);

    if ($total !== 1) {
      $this->addError($attribute, Yii::t('app', 'Debes indicar un único elemento a seguir: negocio, sector o evento.'));
    }
  }
  
  /**
   * Validación: el usuario no puede seguir dos veces el mismo elemento.
   */
  public function validarNoDuplicado($attribute): void
  {
    if (
      $this->hasErrors('id_usuario')
      || $this->hasErrors('id_negocio')
      || $this->hasErrors('id_sector')
      || $this->hasErrors('id_evento')
    ) {
      return;
    }

    $query = static::find()->where([
      'id_usuario' => (int) $this->id_usuario,
      'id_negocio' => $this->id_negocio !== null ? (int) $this->id_negocio : null,
      'id_sector' => $this->id_sector !== null ? (int) $this->id_sector : null,
      'id_evento' => $this->id_evento !== null ? (int) $this->id_evento : null,
    ]);

    if (!$this->isNewRecord) {
      $query->andWhere(['<>', 'id_seguimiento', $this->id_seguimiento]);
    }

    if ($query->exists()) {
      $this->addError($attribute, Yii::t('app', 'Ya estás siguiendo este elemento.'));
    }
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
  if ($this->id_negocio) {
      return 'Negocio: ' . ($this->negocio !== null ? $this->negocio->nombre : $this->id_negocio);
    }
    if ($this->id_sector) {
      return 'Sector: ' . ($this->sector !== null ? $this->sector->nombre : $this->id_sector);
    }
    if ($this->id_evento) {
      return 'Evento: ' . ($this->evento !== null ? $this->evento->titulo : $this->id_evento);
    }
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