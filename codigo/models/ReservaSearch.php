<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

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
        $query = Reserva::find()->alias('reserva');
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1');
        } elseif ($usuario->esAdministrador()) {
            // El administrador ve todas las reservas
        } elseif ($usuario->esGestor()) {
            $query->joinWith('negocio')
                ->andWhere([
                    'or',
                    ['negocio.id_usuario_gestor' => (int) $usuario->id_usuario],
                    ['reserva.id_usuario' => (int) $usuario->id_usuario],
                ]);
        } else {
            // Clientes, patrocinadores y demás usuarios autenticados ven solo sus propias reservas
            $query->andWhere(['reserva.id_usuario' => (int) $usuario->id_usuario]);
        }

        // Prefijar ordenación con "reserva." para evitar ambigüedad en columnas como id_negocio
        $sortAttributes = [];
        foreach ($this->attributes() as $attr) {
            $sortAttributes[$attr] = [
                'asc' => ["reserva.$attr" => SORT_ASC],
                'desc' => ["reserva.$attr" => SORT_DESC],
            ];
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => $sortAttributes,
                'defaultOrder' => ['fecha_hora_inicio' => SORT_DESC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'reserva.id_reserva' => $this->id_reserva,
            'reserva.id_usuario' => $this->id_usuario,
            'reserva.id_negocio' => $this->id_negocio,
            'reserva.id_servicio' => $this->id_servicio,
            'reserva.id_recurso' => $this->id_recurso,
            'reserva.num_plazas' => $this->num_plazas,
            'reserva.estado' => $this->estado,
            'reserva.recordatorio_enviado' => $this->recordatorio_enviado,
            'reserva.registro_usuario' => $this->registro_usuario,
        ]);

        $query->andFilterWhere(['like', 'reserva.codigo_localizador', $this->codigo_localizador])
            ->andFilterWhere(['like', 'reserva.fecha_hora_inicio', $this->fecha_hora_inicio])
            ->andFilterWhere(['like', 'reserva.fecha_hora_fin', $this->fecha_hora_fin])
            ->andFilterWhere(['like', 'reserva.fecha_cancelacion', $this->fecha_cancelacion])
            ->andFilterWhere(['like', 'reserva.idioma_cliente', $this->idioma_cliente])
            ->andFilterWhere(['like', 'reserva.notas_cliente', $this->notas_cliente])
            ->andFilterWhere(['like', 'reserva.motivo_cancelacion', $this->motivo_cancelacion]);

        return $dataProvider;
    }
}