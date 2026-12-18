<?php

namespace app\models;

/**
 * Modelo de la tabla "configuracion" (parámetros globales "variable"/"valor").
 *
 * @property int    $id_configuracion
 * @property string $variable
 * @property string $valor
 */
class Configuracion extends \yii\db\ActiveRecord
{
  
  //Caché de la petición actual: [variable => valor].
  private static $_cache= null;
  
  //--->>>
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //--->>>
  
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return '{{%configuracion}}';
  }
  
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
      return [
          [['variable', 'valor'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
          [['variable', 'valor'], 'required'],
          [['variable'], 'string', 'max' => 100],
          [['variable'], 'match', 'pattern' => '/^[a-z0-9_]+\z/',
              'message' => 'Sólo se admiten minúsculas, números y guion bajo.'],
          [['variable'], 'unique'],
          [['valor'], 'string', 'max' => 255],
      ];
  }
  
  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id_configuracion'=>'Id',
      'variable'=>'Variable',
      'valor'=>'Valor',
    ];
  }
  
  //PENDIENTE: Método "scenarios" (opcional). No es necesario.
  //PENDIENTE: Método "find" (opcional). No es necesario personalizarlo.
  
  /**
   * {@inheritdoc}
   */
  public function afterSave( $insert, $changedAttributes)
  {
    parent::afterSave( $insert, $changedAttributes);
    self::$_cache= null;
  }
  
  /**
   * {@inheritdoc}
   */
  public function afterDelete()
  {
    parent::afterDelete();
    self::$_cache= null;
  }
  
  //<<<---
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //<<<---
  
  //--->>>
  // Métodos de utilidad para leer la configuración.
  //--->>>
  
  /**
   * Obtiene el valor de una variable de configuración.
   * Ejemplo: Configuracion::get( 'numero_lineas_pagina', 20);
   *
   * @param string $variable Nombre de la variable.
   * @param mixed $default Valor a devolver si la variable no existe.
   * @return mixed
   */
  public static function get( $variable, $default = null)
  {
    if (self::$_cache === null) {
      //Se cargan todas las variables en una sola consulta.
      self::$_cache= static::find()
        ->select( ['valor', 'variable'])
        ->indexBy( 'variable')
        ->column();
    }
    
    return self::$_cache[$variable] ?? $default;
  }
  
  /**
   * Obtiene el valor de una variable de configuración como entero.
   *
   * @param string $variable Nombre de la variable.
   * @param int $default Valor a devolver si la variable no existe.
   * @return int
   */
  public static function getInt( $variable, $default = 0)
  {
    $valor = filter_var(static::get($variable, $default), FILTER_VALIDATE_INT);
    return $valor === false ? (int) $default : $valor;
  }
  
  //<<<---
  // Métodos de utilidad para leer la configuración.
  //<<<---
  
}