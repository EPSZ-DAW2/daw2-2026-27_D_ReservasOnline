<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Reserva;

/**
 * ReservaSearch represents the model behind the search form of `app\models\Reserva`.
 */
class ReservaSearch extends Reserva
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_reserva', 'id_usuario', 'id_negocio', 'id_servicio', 'id_recurso', 'num_plazas', 'estado', 'recordatorio_enviado', 'registro_usuario'], 'integer'],
            [['codigo_localizador', 'fecha_hora_inicio', 'fecha_hora_fin', 'idioma_cliente', 'notas_cliente', 'fecha_cancelacion', 'motivo_cancelacion'], 'safe'],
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
        $query = Reserva::find();
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            $query->where('0=1');
        } elseif ($usuario->esCliente()) {
            $query->andWhere(['reserva.id_usuario' => $usuario->id_usuario]);
        } elseif ($usuario->esGestor()) {
            $query->joinWith('negocio')
                  ->andWhere(['negocio.id_usuario_gestor' => $usuario->id_usuario]);
        } elseif (!$usuario->esAdministrador()) {
            $query->where('0=1');
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['reserva.fecha_hora_inicio' => SORT_DESC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'reserva.id_reserva' => $this->id_reserva,
            'reserva.id_usuario' => $this->id_usuario,
            'reserva.id_negocio' => $this->id_negocio,
            'reserva.id_servicio' => $this->id_servicio,
            'reserva.id_recurso' => $this->id_recurso,
            'reserva.fecha_hora_inicio' => $this->fecha_hora_inicio,
            'reserva.fecha_hora_fin' => $this->fecha_hora_fin,
            'reserva.num_plazas' => $this->num_plazas,
            'reserva.estado' => $this->estado,
            'reserva.fecha_cancelacion' => $this->fecha_cancelacion,
            'reserva.recordatorio_enviado' => $this->recordatorio_enviado,
            'reserva.registro_usuario' => $this->registro_usuario,
        ]);

        $query->andFilterWhere(['like', 'reserva.codigo_localizador', $this->codigo_localizador])
            ->andFilterWhere(['like', 'reserva.idioma_cliente', $this->idioma_cliente])
            ->andFilterWhere(['like', 'reserva.notas_cliente', $this->notas_cliente])
            ->andFilterWhere(['like', 'reserva.motivo_cancelacion', $this->motivo_cancelacion]);

        return $dataProvider;
    }
}
