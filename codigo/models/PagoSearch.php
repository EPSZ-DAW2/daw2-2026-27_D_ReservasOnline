<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Query;

class PagoSearch extends Pago
{
    public function rules()
    {
        return [
            [['id_pago', 'id_reserva'], 'integer'],
            [['metodo_pago', 'tipo_cobro', 'moneda', 'referencia_pasarela', 'estado_pago', 'fecha_hora'], 'safe'],
            [['importe'], 'number'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Pago::find()->alias('pago');
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1'); // Invitados no ven nada
        } elseif ($usuario->esAdministrador()) {
            // El administrador ve todos los pagos (reservas y eventos)
        } elseif ($usuario->esGestor()) {
            $userId = (int) $usuario->id_usuario;

            // Reservas de sus negocios + sus propias reservas personales
            $reservasSubquery = (new Query())
                ->select('r.id_reserva')
                ->from(['r' => 'reserva'])
                ->innerJoin(['n' => 'negocio'], 'n.id_negocio = r.id_negocio')
                ->where([
                    'or',
                    ['n.id_usuario_gestor' => $userId],
                    ['r.id_usuario' => $userId],
                ]);

            // Entradas de eventos de sus negocios + sus propias entradas personales
            $eventosSubquery = (new Query())
                ->select('ae.id_pago')
                ->from(['ae' => 'asistente_evento'])
                ->innerJoin(['e' => 'evento'], 'e.id_evento = ae.id_evento')
                ->innerJoin(['n' => 'negocio'], 'n.id_negocio = e.id_negocio')
                ->where(['is not', 'ae.id_pago', null])
                ->andWhere([
                    'or',
                    ['n.id_usuario_gestor' => $userId],
                    ['ae.id_usuario' => $userId],
                ]);

            $query->andWhere([
                'or',
                ['pago.id_reserva' => $reservasSubquery],
                ['pago.id_pago' => $eventosSubquery],
            ]);
        } else {
            // Clientes, patrocinadores y demás usuarios autenticados ven sus propios pagos (reservas y eventos)
            $userId = (int) $usuario->id_usuario;

            $reservasSubquery = (new Query())
                ->select('r.id_reserva')
                ->from(['r' => 'reserva'])
                ->where(['r.id_usuario' => $userId]);

            $eventosSubquery = (new Query())
                ->select('ae.id_pago')
                ->from(['ae' => 'asistente_evento'])
                ->where(['is not', 'ae.id_pago', null])
                ->andWhere(['ae.id_usuario' => $userId]);

            $query->andWhere([
                'or',
                ['pago.id_reserva' => $reservasSubquery],
                ['pago.id_pago' => $eventosSubquery],
            ]);
        }

        // Prefijar ordenación con "pago." para evitar ambigüedad de columnas
        $sortAttributes = [];
        foreach ($this->attributes() as $attr) {
            $sortAttributes[$attr] = [
                'asc' => ["pago.$attr" => SORT_ASC],
                'desc' => ["pago.$attr" => SORT_DESC],
            ];
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => $sortAttributes,
                'defaultOrder' => ['fecha_hora' => SORT_DESC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'pago.id_pago' => $this->id_pago,
            'pago.id_reserva' => $this->id_reserva,
            'pago.importe' => $this->importe,
        ]);

        $query->andFilterWhere(['like', 'pago.fecha_hora', $this->fecha_hora])
            ->andFilterWhere(['like', 'pago.metodo_pago', $this->metodo_pago])
            ->andFilterWhere(['like', 'pago.tipo_cobro', $this->tipo_cobro])
            ->andFilterWhere(['like', 'pago.moneda', $this->moneda])
            ->andFilterWhere(['like', 'pago.referencia_pasarela', $this->referencia_pasarela])
            ->andFilterWhere(['like', 'pago.estado_pago', $this->estado_pago]);

        return $dataProvider;
    }
}