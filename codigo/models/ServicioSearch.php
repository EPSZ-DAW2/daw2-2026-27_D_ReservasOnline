<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Query;

class ServicioSearch extends Servicio
{
    public function rules()
    {
        $textos = ['nombre', 'descripcion'];

        return [
            [$textos, 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_servicio', 'id_negocio', 'duracion_minutos', 'requiere_fianza', 'activo'], 'integer'],
            [$textos, 'string'],
            [['precio', 'importe_fianza'], 'number'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Servicio::find()
            ->alias('servicio')
            ->with('negocio');

        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            $query->where('0=1');
        } elseif ($usuario->esGestor()) {
            $negociosSubquery = (new Query())
                ->select('n.id_negocio')
                ->from(['n' => '{{%negocio}}'])
                ->where(['n.id_usuario_gestor' => (int) $usuario->id_usuario]);
            $query->andWhere(['servicio.id_negocio' => $negociosSubquery]);
        } elseif (!$usuario->esAdministrador()) {
            $query->where('0=1');
        }

        $sortAttributes = [];
        foreach ($this->attributes() as $attr) {
            $sortAttributes[$attr] = [
                'asc' => ["servicio.$attr" => SORT_ASC],
                'desc' => ["servicio.$attr" => SORT_DESC],
            ];
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => $sortAttributes,
                'defaultOrder' => ['nombre' => SORT_ASC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'servicio.id_servicio' => $this->id_servicio,
            'servicio.id_negocio' => $this->id_negocio,
            'servicio.duracion_minutos' => $this->duracion_minutos,
            'servicio.precio' => $this->precio,
            'servicio.requiere_fianza' => $this->requiere_fianza,
            'servicio.importe_fianza' => $this->importe_fianza,
            'servicio.activo' => $this->activo,
        ]);

        $query->andFilterWhere(['like', 'servicio.nombre', $this->nombre])
            ->andFilterWhere(['like', 'servicio.descripcion', $this->descripcion]);

        return $dataProvider;
    }
}