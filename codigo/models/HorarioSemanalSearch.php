<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\HorarioSemanal;

/**
 * HorarioSemanalSearch represents the model behind the search form of `app\models\HorarioSemanal`.
 */
class HorarioSemanalSearch extends HorarioSemanal
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_horario_semanal', 'id_negocio', 'id_recurso', 'dia_semana'], 'integer'],
            [['hora_apertura', 'hora_cierre'], 'safe'],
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
        $query = HorarioSemanal::find();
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
            'horario_semanal.id_horario_semanal' => $this->id_horario_semanal,
            'horario_semanal.id_negocio' => $this->id_negocio,
            'horario_semanal.id_recurso' => $this->id_recurso,
            'horario_semanal.dia_semana' => $this->dia_semana,
            'horario_semanal.hora_apertura' => $this->hora_apertura,
            'horario_semanal.hora_cierre' => $this->hora_cierre,
        ]);

        return $dataProvider;
    }
}
