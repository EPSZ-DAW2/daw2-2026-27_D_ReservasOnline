<?php

namespace app\models;

use Yii;
use yii\db\Expression;
use yii\helpers\HtmlPurifier;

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
    public const SCENARIO_VALORAR_RESERVA = 'valorarReserva';
    public const SCENARIO_RESPONDER = 'responder';
    public const SCENARIO_ADMIN = 'admin';

    public static function tableName()
    {
        return '{{%comentario}}';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $todos = $scenarios[self::SCENARIO_DEFAULT];

        $scenarios[self::SCENARIO_ADMIN] = $todos;

        $scenarios[self::SCENARIO_RESPONDER] = array_map(
            fn($attr) => $attr === 'texto' ? $attr : "!$attr",
            $todos
        );

        $scenarios[self::SCENARIO_VALORAR_RESERVA] = array_map(
            fn($attr) => in_array($attr, ['puntuacion', 'texto'], true) ? $attr : "!$attr",
            $todos
        );

        $protegidos = [
            'id_usuario', 'id_comentario_padre',
            'num_denuncias', 'fecha_primera_denuncia', 'bloqueado', 'motivo_bloqueo',
        ];
        $scenarios[self::SCENARIO_DEFAULT] = array_map(
            fn($attr) => in_array($attr, $protegidos, true) ? "!$attr" : $attr,
            $todos
        );

        return $scenarios;
    }

    public function rules()
    {
        return [
            ['texto', 'filter', 'skipOnEmpty' => true, 'skipOnArray' => true, 'filter' => function ($value) {
                return trim(HtmlPurifier::process((string) $value, [
                    'AutoFormat.RemoveEmpty' => true,
                    'AutoFormat.RemoveEmpty.RemoveNbsp' => true,
                ]));
            }],
            [['motivo_bloqueo', 'fecha_primera_denuncia'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_reserva', 'id_comentario_padre', 'puntuacion', 'motivo_bloqueo', 'fecha_primera_denuncia'], 'default', 'value' => null],
            [['num_denuncias'], 'default', 'value' => 0],
            [['bloqueado'], 'default', 'value' => 0],

            [['id_negocio', 'id_usuario', 'texto'], 'required'],
            [['texto'], 'string'],
            ['texto', 'validarTextoNoVacio', 'skipOnError' => true],

            [['id_negocio', 'id_usuario', 'id_reserva', 'id_comentario_padre'], 'integer'],

            
            ['puntuacion', 'filter', 'skipOnEmpty' => false, 'skipOnArray' => true, 'filter' => function ($value) {
                return (!$this->hasErrors('id_comentario_padre')
                    && !is_array($this->id_comentario_padre)
                    && !empty($this->id_comentario_padre)) ? null : $value;
            }],
            ['puntuacion', 'required',
                'when' => fn($model) => !$model->hasErrors('id_comentario_padre')
                    && !is_array($model->id_comentario_padre)
                    && empty($model->id_comentario_padre),
                'whenClient' => 'function() { return false; }',
            ],
            [['puntuacion'], 'integer', 'min' => 1, 'max' => 5],

            [['num_denuncias'], 'integer', 'min' => 0],
            [['bloqueado'], 'boolean'],
            [['motivo_bloqueo'], 'string', 'max' => 255],
            [['fecha_primera_denuncia'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],

            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => 'id_negocio'],
            [['id_usuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => 'id_usuario'],
            [['id_reserva'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
                'targetClass' => Reserva::class, 'targetAttribute' => 'id_reserva'],
            [['id_comentario_padre'], 'exist', 'skipOnError' => true, 'skipOnEmpty' => true,
                'targetClass' => self::class, 'targetAttribute' => 'id_comentario'],

            ['id_comentario_padre', 'validarComentarioPadre', 'skipOnError' => true, 'skipOnEmpty' => true],
            ['id_reserva', 'validarReserva', 'skipOnError' => true, 'skipOnEmpty' => true],
        ];
    }

    public function validarTextoNoVacio($attribute): void
    {
        $plano = html_entity_decode(strip_tags($this->$attribute), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (trim(preg_replace('/\xc2\xa0/', ' ', $plano)) === '') {
            $this->addError($attribute, Yii::t('app', 'El comentario no puede estar vacío.'));
        }
    }

    public function validarComentarioPadre($attribute): void
    {
        if (!$this->isNewRecord && (int) $this->$attribute === (int) $this->id_comentario) {
            $this->addError($attribute, Yii::t('app', 'Un comentario no puede ser respuesta de sí mismo.'));
            return;
        }
        if ($this->hasErrors('id_negocio')) {
            return;
        }

        $padre = static::findOne((int) $this->$attribute);
        if ($padre === null || (int) $padre->id_negocio !== (int) $this->id_negocio) {
            $this->addError($attribute, Yii::t('app', 'El comentario padre no pertenece a este establecimiento.'));
        }
    }

    public function validarReserva($attribute): void
    {
        if ($this->hasErrors('id_negocio')) {
            return;
        }

        $reserva = Reserva::findOne((int) $this->$attribute);
        if ($reserva === null || (int) $reserva->id_negocio !== (int) $this->id_negocio) {
            $this->addError($attribute, Yii::t('app', 'La reserva seleccionada no pertenece a este establecimiento.'));
            return;
        }

        if (empty($this->id_comentario_padre)) {
            $query = static::find()
                ->where(['id_reserva' => $reserva->id_reserva, 'id_comentario_padre' => null]);
            if (!$this->isNewRecord) {
                $query->andWhere(['!=', 'id_comentario', $this->id_comentario]);
            }
            if ($query->exists()) {
                $this->addError($attribute, Yii::t('app', 'Ya existe una valoración para esta reserva.'));
            }
        }
    }

    public function attributeLabels()
    {
        return [
            'id_comentario' => 'Id',
            'id_negocio' => 'Negocio',
            'id_reserva' => 'Reserva',
            'id_usuario' => 'Autor',
            'id_comentario_padre' => 'Responde a',
            'puntuacion' => 'Puntuación',
            'texto' => 'Comentario',
            'num_denuncias' => 'Denuncias',
            'fecha_primera_denuncia' => 'Primera denuncia',
            'bloqueado' => 'Bloqueado',
            'motivo_bloqueo' => 'Motivo del bloqueo',
            'fecha_creacion' => 'Publicado el',
        ];
    }

    public static function findVisibles()
    {
        return static::find()->where(['bloqueado' => 0]);
    }

    public function getEsRespuesta(): bool
    {
        return !empty($this->id_comentario_padre);
    }

    /**
     * Incrementa el contador de denuncias de forma atómica y bloquea si alcanza el umbral.
     */
    public function denunciar(): bool
    {
        if ($this->isNewRecord) {
            return false;
        }

        $afectadas = static::updateAllCounters(
            ['num_denuncias' => 1],
            ['id_comentario' => $this->id_comentario, 'bloqueado' => 0]
        );
        if ($afectadas === 0) {
            $this->refresh();
            return false;
        }

        if (!$this->refresh()) {
            return false;
        }

        if ($this->fecha_primera_denuncia === null) {
            static::updateAll(
                ['fecha_primera_denuncia' => new Expression('NOW()')],
                ['id_comentario' => $this->id_comentario, 'fecha_primera_denuncia' => null]
            );
        }

        $limite = Configuracion::getInt('numero_denuncias_bloqueo', 5);
        if ($limite <= 0) {
            $limite = 5;
        }

        if (!(int) $this->bloqueado && (int) $this->num_denuncias >= $limite) {
            static::updateAll(
                [
                    'bloqueado' => 1,
                    'motivo_bloqueo' => Yii::t('app', 'Bloqueado automáticamente por número de denuncias.'),
                ],
                ['id_comentario' => $this->id_comentario, 'bloqueado' => 0]
            );
        }

        return $this->refresh();
    }

    public function getNegocio()
    {
        return $this->hasOne(Negocio::class, ['id_negocio' => 'id_negocio']);
    }

    public function getReserva()
    {
        return $this->hasOne(Reserva::class, ['id_reserva' => 'id_reserva']);
    }

    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id_usuario' => 'id_usuario']);
    }

    public function getComentarioPadre()
    {
        return $this->hasOne(self::class, ['id_comentario' => 'id_comentario_padre']);
    }

    public function getRespuestas()
    {
        return $this->hasMany(self::class, ['id_comentario_padre' => 'id_comentario']);
    }
}