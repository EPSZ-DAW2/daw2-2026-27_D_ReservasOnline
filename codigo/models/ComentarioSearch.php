<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Comentario;

/**
 * ComentarioSearch represents the model behind the search form of `app\models\Comentario`.
 */
class ComentarioSearch extends Comentario
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_comentario', 'id_negocio', 'id_reserva', 'id_usuario', 'id_comentario_padre', 'puntuacion', 'num_denuncias', 'bloqueado'], 'integer'],
            [['texto', 'fecha_primera_denuncia', 'motivo_bloqueo', 'fecha_creacion'], 'safe'],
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
        $query = Comentario::find();
        $usuario = Yii::$app->user->identity;
        if ($usuario === null || !$usuario->esAdministrador()) {
            $query->andWhere(['bloqueado' => 0]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['fecha_creacion' => SORT_DESC]],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id_comentario' => $this->id_comentario,
            'id_negocio' => $this->id_negocio,
            'id_reserva' => $this->id_reserva,
            'id_usuario' => $this->id_usuario,
            'id_comentario_padre' => $this->id_comentario_padre,
            'puntuacion' => $this->puntuacion,
            'num_denuncias' => $this->num_denuncias,
            'fecha_primera_denuncia' => $this->fecha_primera_denuncia,
            'bloqueado' => $this->bloqueado,
            'fecha_creacion' => $this->fecha_creacion,
        ]);

        $query->andFilterWhere(['like', 'texto', $this->texto])
            ->andFilterWhere(['like', 'motivo_bloqueo', $this->motivo_bloqueo]);

        return $dataProvider;
    }
}
