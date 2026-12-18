<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Query;

class ReservaSearch extends Reserva
{
    public function rules()
    {
        $textos = [
            'codigo_localizador', 'fecha_hora_inicio', 'fecha_hora_fin',
            'idioma_cliente', 'notas_cliente', 'fecha_cancelacion', 'motivo_cancelacion',
        ];

        return [
            [$textos, 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_reserva', 'id_usuario', 'id_negocio', 'id_servicio', 'id_recurso', 'num_plazas', 'estado', 'recordatorio_enviado', 'registro_usuario'], 'integer'],
            [$textos, 'string'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Reserva::find()
            ->alias('reserva')
            ->with(['negocio', 'servicio', 'recurso', 'usuario']);
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1');
        } elseif ($usuario->esGestor()) {
            $userId = (int) $usuario->id_usuario;
            $negociosSubquery = (new Query())
                ->select('n.id_negocio')
                ->from(['n' => '{{%negocio}}'])
                ->where(['n.id_usuario_gestor' => $userId]);

            $query->andWhere([
                'or',
                ['reserva.id_negocio' => $negociosSubquery],
                ['reserva.id_usuario' => $userId],
            ]);
        } elseif (!$usuario->esAdministrador()) {
            $query->andWhere(['reserva.id_usuario' => (int) $usuario->id_usuario]);
        }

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