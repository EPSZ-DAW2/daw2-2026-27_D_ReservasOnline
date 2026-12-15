<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * @property int $id_usuario
 * @property string $nombre
 * @property string|null $apellidos
 * @property string $email
 * @property string|null $telefono
 * @property string $fecha_creacion
 * @property string $rol
 * @property string $password
 */
class Usuario extends ActiveRecord implements IdentityInterface
{
    public $password1;
    public $password2;

    public static function tableName(): string
    {
        return '{{%usuario}}';
    }

    public function rules(): array
    {
        return [
            [['nombre', 'email', 'password'], 'required'],
            [['nombre'], 'string', 'max' => 100],
            [['apellidos', 'password'], 'string', 'max' => 255],
            [['email'], 'string', 'max' => 150],
            [['email'], 'email'],
            [['email'], 'unique'],
            [['telefono'], 'string', 'max' => 25],
            [['rol'], 'in', 'range' => ['cliente', 'gestor', 'admin']],
            [['rol'], 'default', 'value' => 'cliente'],
            [['password1', 'password2'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id_usuario' => 'ID',
            'nombre' => 'Nombre',
            'apellidos' => 'Apellidos',
            'email' => 'Correo electrónico',
            'telefono' => 'Teléfono',
            'fecha_creacion' => 'Fecha de alta',
            'rol' => 'Rol',
            'password' => 'Contraseña',
        ];
    }

    public static function findIdentity($id): ?IdentityInterface
    {
        return !empty($id) ? static::findOne($id) : null;
    }

    public static function findIdentityByAccessToken($token, $type = null): ?IdentityInterface
    {
        return !empty($token) ? static::findOne(['email' => $token]) : null;
    }

    public static function findByUsername(string $username): ?self
    {
        return static::findOne(['email' => $username]);
    }

    public function getId(): int|string|null
    {
        return $this->id_usuario;
    }

    public function getUsername(): string
    {
        return (string)$this->email;
    }

    public function getNombreCompleto(): string
    {
        return trim($this->nombre . ' ' . ($this->apellidos ?? ''));
    }

    public function getAuthKey(): string
    {
        return sha1($this->id_usuario . '|' . $this->email);
    }

    public function validateAuthKey($authKey): bool
    {
        return $this->getAuthKey() === $authKey;
    }

    public function validatePassword(string $password): bool
    {
        $stored = (string)$this->password;
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$')) {
            return Yii::$app->security->validatePassword($password, $stored);
        }
        return hash_equals($stored, $password);
    }

    public function isAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function isGestor(): bool
    {
        return $this->rol === 'gestor';
    }

    public function puedeGestionarG5(): bool
    {
        return in_array($this->rol, ['gestor', 'admin'], true);
    }
}
