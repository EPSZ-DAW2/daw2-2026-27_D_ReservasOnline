<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Incidencia;

/**
 * IncidenciaSearch represents the model behind the search form of `app\models\Incidencia`.
 */
class IncidenciaSearch extends Incidencia
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_incidencia', 'id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario'], 'integer'],
            [['fecha_hora', 'clase', 'texto', 'fecha_lectura', 'fecha_aceptacion_moderador'], 'safe'],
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
        $query = Incidencia::find();
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            $query->where('0=1');
        } elseif (!$usuario->esAdministrador()) {
            $query->andWhere([
                'or',
                ['id_usuario_destino' => $usuario->id_usuario],
                ['id_usuario_origen' => $usuario->id_usuario],
            ]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['fecha_hora' => SORT_DESC]],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id_incidencia' => $this->id_incidencia,
            'fecha_hora' => $this->fecha_hora,
            'id_usuario_origen' => $this->id_usuario_origen,
            'id_usuario_destino' => $this->id_usuario_destino,
            'id_negocio' => $this->id_negocio,
            'id_reserva' => $this->id_reserva,
            'id_comentario' => $this->id_comentario,
            'fecha_lectura' => $this->fecha_lectura,
            'fecha_aceptacion_moderador' => $this->fecha_aceptacion_moderador,
        ]);

        $query->andFilterWhere(['like', 'clase', $this->clase])
            ->andFilterWhere(['like', 'texto', $this->texto]);

        return $dataProvider;
    }
}
