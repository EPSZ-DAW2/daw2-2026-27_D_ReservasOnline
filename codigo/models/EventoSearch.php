<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Evento;

/**
 * EventoSearch represents the model behind the search form of `app\models\Evento`.
 */
class EventoSearch extends Evento
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_evento', 'id_negocio', 'aforo_total', 'activo'], 'integer'],
            [['titulo', 'slug', 'descripcion', 'fecha_inicio', 'fecha_fin', 'cartel_url'], 'safe'],
            [['precio_entrada'], 'number'],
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
        $query = Evento::find();
        $usuario = Yii::$app->user->identity;
        if ($usuario === null || $usuario->esCliente() || $usuario->esPatrocinador()) {
            $query->andWhere(['publico' => 1, 'bloqueado' => 0]);
        } elseif ($usuario->esGestor()) {
            $query->andWhere([
                'or',
                ['publico' => 1, 'bloqueado' => 0],
                ['id_organizador' => $usuario->id_usuario],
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
            'id_evento' => $this->id_evento,
            'id_negocio' => $this->id_negocio,
            'fecha_inicio' => $this->fecha_inicio,
            'fecha_fin' => $this->fecha_fin,
            'aforo_total' => $this->aforo_total,
            'precio_entrada' => $this->precio_entrada,
            'activo' => $this->activo,
        ]);

        $query->andFilterWhere(['like', 'titulo', $this->titulo])
            ->andFilterWhere(['like', 'slug', $this->slug])
            ->andFilterWhere(['like', 'descripcion', $this->descripcion])
            ->andFilterWhere(['like', 'cartel_url', $this->cartel_url]);

        return $dataProvider;
    }
}
