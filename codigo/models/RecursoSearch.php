<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Recurso;

/**
 * RecursoSearch represents the model behind the search form of `app\models\Recurso`.
 */
class RecursoSearch extends Recurso
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_recurso', 'id_negocio', 'capacidad', 'activo'], 'integer'],
            [['nombre', 'tipo', 'descripcion'], 'safe'],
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
        $query = Recurso::find();
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            $query->where('0=1');
        } elseif (!$usuario->esAdministrador()) {
            $query->joinWith('negocio')
                  ->andWhere(['negocio.id_usuario_gestor' => $usuario->id_usuario]);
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
            'recurso.id_recurso' => $this->id_recurso,
            'recurso.id_negocio' => $this->id_negocio,
            'recurso.capacidad' => $this->capacidad,
            'recurso.activo' => $this->activo,
        ]);

        $query->andFilterWhere(['like', 'recurso.nombre', $this->nombre])
            ->andFilterWhere(['like', 'recurso.tipo', $this->tipo])
            ->andFilterWhere(['like', 'recurso.descripcion', $this->descripcion]);

        return $dataProvider;
    }
}