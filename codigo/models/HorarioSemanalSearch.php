<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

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
        $query = HorarioSemanal::find()->with('recurso');
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1');
        } elseif ($usuario->esAdministrador()) {
            $query->with('negocio');
        } else {
            $query->joinWith('negocio')
                ->andWhere(['negocio.id_usuario_gestor' => (int) $usuario->id_usuario]);
        }

        // Prefijar ordenación con "horario_semanal." para evitar ambigüedad en id_negocio con el join
        $sortAttributes = [];
        foreach ($this->attributes() as $attr) {
            $sortAttributes[$attr] = [
                'asc' => ["horario_semanal.$attr" => SORT_ASC],
                'desc' => ["horario_semanal.$attr" => SORT_DESC],
            ];
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['attributes' => $sortAttributes],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'horario_semanal.id_horario_semanal' => $this->id_horario_semanal,
            'horario_semanal.id_negocio' => $this->id_negocio,
            'horario_semanal.id_recurso' => $this->id_recurso,
            'horario_semanal.dia_semana' => $this->dia_semana,
        ]);

        $query->andFilterWhere(['like', 'horario_semanal.hora_apertura', $this->hora_apertura])
            ->andFilterWhere(['like', 'horario_semanal.hora_cierre', $this->hora_cierre]);

        return $dataProvider;
    }
}
