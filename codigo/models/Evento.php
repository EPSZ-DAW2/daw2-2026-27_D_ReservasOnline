<?php

namespace app\models;

use Yii;
use yii\helpers\Inflector;

/**
 * This is the model class for table "evento".
 *
 * @property int $id_evento
 * @property int $id_negocio
 * @property string $titulo
 * @property string $slug
 * @property string|null $descripcion
 * @property string $fecha_inicio
 * @property string $fecha_fin
 * @property int $aforo_total
 * @property float $precio_entrada
 * @property string|null $cartel_url
 * @property int $activo
 *
 * @property Anuncio[] $anuncios
 * @property AsistenteEvento[] $asistenteEventos
 * @property Negocio $negocio
 * @property Seguimiento[] $seguimientos
 */
class Evento extends \yii\db\ActiveRecord
{

    const INACTIVO = 0;
    const ACTIVO = 1;

    public const SCENARIO_ADMIN = 'admin';


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'evento';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_ADMIN] = $scenarios[self::SCENARIO_DEFAULT];
        // activo sigue validándose, pero no se asigna masivamente fuera de admin
        $scenarios[self::SCENARIO_DEFAULT] = array_map(
            fn($attr) => $attr === 'activo' ? '!activo' : $attr,
            $scenarios[self::SCENARIO_DEFAULT]
        );

        return $scenarios;
    }

    public function beforeValidate()
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        if (!is_array($this->slug) && !is_array($this->titulo)) {
            $slug = trim((string) $this->slug);
            $titulo = trim((string) $this->titulo);
            if ($slug === '' && $titulo !== '') {
                $this->slug = $this->generarSlugUnico($titulo);
            }
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['titulo', 'slug', 'descripcion', 'cartel_url', 'fecha_inicio', 'fecha_fin'], 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['descripcion', 'cartel_url'], 'default', 'value' => null],
            [['precio_entrada'], 'default', 'value' => 0.00],
            [['activo'], 'default', 'value' => self::ACTIVO],

            [['id_negocio', 'titulo', 'slug', 'fecha_inicio', 'fecha_fin', 'aforo_total'], 'required'],
            [['id_negocio'], 'integer'],
            [['aforo_total'], 'integer', 'min' => 1,
                'tooSmall' => Yii::t('app', 'El aforo debe ser mayor que cero.')],
            ['aforo_total', 'validarAforoMinimo', 'skipOnError' => true],
            [['activo'], 'boolean'],
            [['descripcion'], 'string'],

            [['fecha_inicio', 'fecha_fin'], 'filter', 'filter' => [self::class, 'normalizarFechaHora'], 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['fecha_inicio', 'fecha_fin'], 'datetime',
                'format' => 'php:Y-m-d H:i:s',
                'message' => Yii::t('app', 'La fecha debe tener el formato AAAA-MM-DD HH:MM:SS.')],
            [['fecha_fin'], 'compare',
                'compareAttribute' => 'fecha_inicio',
                'operator' => '>',
                'when' => fn($model) => !$model->hasErrors('fecha_inicio')
                    && !$model->hasErrors('fecha_fin')
                    && !empty($model->fecha_inicio)
                    && !empty($model->fecha_fin),
                'message' => Yii::t('app', 'La fecha de fin debe ser posterior a la fecha de inicio.')],

            [['precio_entrada'], 'number', 'min' => 0, 'max' => 99999999.99,
                'tooSmall' => Yii::t('app', 'El precio no puede ser negativo.')],
            [['titulo'], 'string', 'max' => 180],
            [['slug'], 'string', 'max' => 200],
            [['cartel_url'], 'string', 'max' => 255],
            [['cartel_url'], 'match', 'not' => true, 'pattern' => '/^(?:javascript|data|vbscript):/i',
                'message' => Yii::t('app', 'La ruta o URL del cartel no es válida.')],
            [['slug'], 'unique'],
            [['id_negocio'], 'exist', 'skipOnError' => true, 'targetClass' => Negocio::class, 'targetAttribute' => ['id_negocio' => 'id_negocio']],
        ];
    }

    public function validarAforoMinimo($attribute): void
    {
        if ($this->isNewRecord) {
            return;
        }
        $vendidas = $this->getEntradasVendidas();
        if ((int) $this->$attribute < $vendidas) {
            $this->addError($attribute, Yii::t('app', 'El aforo no puede ser inferior a las {n} entradas ya vendidas.', [
                'n' => $vendidas,
            ]));
        }
    }

    public static function normalizarFechaHora($valor)
    {
        if (!is_string($valor) || $valor === '') {
            return $valor;
        }

        $limpio = str_replace('T', ' ', $valor);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            $dt = \DateTime::createFromFormat($fmt, $limpio);
            $errors = \DateTime::getLastErrors();
            $sinErrores = ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
            if ($dt !== false && $sinErrores) {
                return $dt->format('Y-m-d H:i:s');
            }
        }

        return $valor;
    }

    protected function generarSlugUnico(string $titulo): string
    {
        $base = Inflector::slug($titulo);
        if ($base === '') {
            $base = 'evento';
        }
        $base = substr($base, 0, 190);
        $slug = $base;
        $contador = 2;

        while (true) {
            $query = static::find()->where(['slug' => $slug]);
            if (!$this->isNewRecord) {
                $query->andWhere(['!=', 'id_evento', $this->id_evento]);
            }
            if (!$query->exists()) {
                return $slug;
            }
            $sufijo = '-' . $contador;
            $slug = substr($base, 0, 200 - strlen($sufijo)) . $sufijo;
            $contador++;
        }
    }

    public function getEntradasVendidas(): int
    {
        return (int) $this->getAsistenteEventos()->sum('num_entradas');
    }

    public function getPlazasDisponibles(): int
    {
        return max(0, (int) $this->aforo_total - $this->getEntradasVendidas());
    }
    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_evento' => Yii::t('app', 'Id Evento'),
            'id_negocio' => Yii::t('app', 'Id Negocio'),
            'titulo' => Yii::t('app', 'Titulo'),
            'slug' => Yii::t('app', 'Slug'),
            'descripcion' => Yii::t('app', 'Descripcion'),
            'fecha_inicio' => Yii::t('app', 'Fecha Inicio'),
            'fecha_fin' => Yii::t('app', 'Fecha Fin'),
            'aforo_total' => Yii::t('app', 'Aforo Total'),
            'precio_entrada' => Yii::t('app', 'Precio Entrada'),
            'cartel_url' => Yii::t('app', 'Cartel Url'),
            'activo' => Yii::t('app', 'Activo'),
        ];
    }

    /**
     * @return bool
     */
    public function isActivo()
    {
        return (int)$this->activo === self::ACTIVO;
    }

    /**
     * @return string
     */
    public function displayEstado()
    {
        return $this->isActivo()
            ? Yii::t('app', 'Activo')
            : Yii::t('app', 'Inactivo');
    }

    public function activar()
    {
        $this->activo = self::ACTIVO;
    }

    public function desactivar()
    {
        $this->activo = self::INACTIVO;
    }

    /**
     * Gets query for [[Anuncios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAnuncios()
    {
        return $this->hasMany(Anuncio::class, ['id_evento' => 'id_evento']);
    }

    /**
     * Gets query for [[AsistenteEventos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAsistenteEventos()
    {
        return $this->hasMany(AsistenteEvento::class, ['id_evento' => 'id_evento']);
    }

    /**
     * Gets query for [[Negocio]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getNegocio()
    {
        return $this->hasOne(Negocio::class, ['id_negocio' => 'id_negocio']);
    }

    /**
     * Gets query for [[Seguimientos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSeguimientos()
    {
        return $this->hasMany(Seguimiento::class, ['id_evento' => 'id_evento']);
    }

}
