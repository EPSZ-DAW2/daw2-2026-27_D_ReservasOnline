<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Patrocinador;

/**
 * PatrocinadorSearch represents the model behind the search form of `app\models\Patrocinador`.
 */
class PatrocinadorSearch extends Patrocinador
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_patrocinador'], 'integer'],
            [['nif_cif', 'razon_social', 'telefono_comercial', 'web_url', 'fecha_alta'], 'safe'],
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
        $query = Patrocinador::find();
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            $query->where('0=1');
        } elseif (!$usuario->esAdministrador()) {
            $query->andWhere(['id_patrocinador' => $usuario->id_usuario]);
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
            'id_patrocinador' => $this->id_patrocinador,
            'fecha_alta' => $this->fecha_alta,
        ]);

        $query->andFilterWhere(['like', 'nif_cif', $this->nif_cif])
            ->andFilterWhere(['like', 'razon_social', $this->razon_social])
            ->andFilterWhere(['like', 'telefono_comercial', $this->telefono_comercial])
            ->andFilterWhere(['like', 'web_url', $this->web_url]);

        return $dataProvider;
    }
}
