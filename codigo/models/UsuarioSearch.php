<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class UsuarioSearch extends Usuario
{
    public function rules()
    {
        $textos = ['username', 'nombre', 'apellidos', 'email', 'telefono', 'fecha_creacion', 'rol'];

        return [
            [$textos, 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_usuario'], 'integer'],
            [$textos, 'string'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Usuario::find()->alias('usuario');
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1');
        } elseif (!$usuario->esAdministrador()) {
            $query->andWhere(['usuario.id_usuario' => (int) $usuario->id_usuario]);
        }

        $sortAttributes = [];
        foreach ($this->attributes() as $attr) {
            if ($attr === 'password') {
                continue;
            }
            $sortAttributes[$attr] = [
                'asc' => ["usuario.$attr" => SORT_ASC],
                'desc' => ["usuario.$attr" => SORT_DESC],
            ];
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => $sortAttributes,
                'defaultOrder' => ['fecha_creacion' => SORT_DESC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'usuario.id_usuario' => $this->id_usuario,
            'usuario.rol' => $this->rol,
        ]);

        $query->andFilterWhere(['like', 'usuario.username', $this->username])
            ->andFilterWhere(['like', 'usuario.nombre', $this->nombre])
            ->andFilterWhere(['like', 'usuario.apellidos', $this->apellidos])
            ->andFilterWhere(['like', 'usuario.email', $this->email])
            ->andFilterWhere(['like', 'usuario.telefono', $this->telefono])
            ->andFilterWhere(['like', 'usuario.fecha_creacion', $this->fecha_creacion]);

        return $dataProvider;
    }
}