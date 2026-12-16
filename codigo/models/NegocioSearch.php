<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Negocio;

/**
 * NegocioSearch represents the model behind the search form of `app\models\Negocio`.
 */
class NegocioSearch extends Negocio
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_negocio', 'id_usuario_gestor', 'id_sector', 'margen_cancelacion', 'activo'], 'integer'],
            [['nombre', 'slug', 'descripcion', 'direccion', 'ciudad', 'codigo_postal', 'telefono', 'email_contacto', 'fecha_creacion'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = Negocio::find();
        $usuario = Yii::$app->user->identity;
        if ($usuario === null || $usuario->esCliente() || $usuario->esPatrocinador()) {
            $query->andWhere(['negocio.visible' => 1, 'negocio.bloqueado_admin' => 0]);
        } elseif ($usuario->esGestor()) {
            $query->andWhere([
                'or',
                ['negocio.visible' => 1, 'negocio.bloqueado_admin' => 0],
                ['negocio.id_usuario_gestor' => $usuario->id_usuario],
            ]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id_negocio' => $this->id_negocio,
            'id_usuario_gestor' => $this->id_usuario_gestor,
            'id_sector' => $this->id_sector,
            'margen_cancelacion' => $this->margen_cancelacion,
            'activo' => $this->activo,
            'fecha_creacion' => $this->fecha_creacion,
        ]);

        $query->andFilterWhere(['like', 'nombre', $this->nombre])
            ->andFilterWhere(['like', 'slug', $this->slug])
            ->andFilterWhere(['like', 'descripcion', $this->descripcion])
            ->andFilterWhere(['like', 'direccion', $this->direccion])
            ->andFilterWhere(['like', 'ciudad', $this->ciudad])
            ->andFilterWhere(['like', 'codigo_postal', $this->codigo_postal])
            ->andFilterWhere(['like', 'telefono', $this->telefono])
            ->andFilterWhere(['like', 'email_contacto', $this->email_contacto]);

        return $dataProvider;
    }
}
