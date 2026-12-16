<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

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
        $query = Pago::find();

        //filtro  según el rol del usuario 
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1'); // Invitados no ven nada
        } elseif ($usuario->esCliente()) {
            // El cliente solo ve los pagos de sus propias reservas
            $query->joinWith('reserva')
                  ->andWhere(['reserva.id_usuario' => $usuario->id_usuario]);
        } elseif ($usuario->esGestor()) {
            // El gestor solo ve los pagos de reservas hechas en sus negocios
            $query->joinWith('reserva.negocio')
                  ->andWhere(['negocio.id_usuario_gestor' => $usuario->id_usuario]);
        } elseif (!$usuario->esAdministrador()) {
            // Patrocinadores u otros perfiles sin acceso a pagos
            $query->where('0=1');
        }
        // Si es administrador, no se añade restricción y ve todos los pagos

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            // 2. Mostrar los pagos más recientes primero
            'sort' => [
                'defaultOrder' => ['fecha_hora' => SORT_DESC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            return $dataProvider;
        }

        //poner prefijo "pago." las columnas que existen en varias tablas
        $query->andFilterWhere([
            'pago.id_pago' => $this->id_pago,
            'pago.id_reserva' => $this->id_reserva,
            'pago.importe' => $this->importe,
            'pago.fecha_hora' => $this->fecha_hora,
        ]);

        $query->andFilterWhere(['like', 'pago.metodo_pago', $this->metodo_pago])
            ->andFilterWhere(['like', 'pago.tipo_cobro', $this->tipo_cobro])
            ->andFilterWhere(['like', 'pago.moneda', $this->moneda])
            ->andFilterWhere(['like', 'pago.referencia_pasarela', $this->referencia_pasarela])
            ->andFilterWhere(['like', 'pago.estado_pago', $this->estado_pago]);

        return $dataProvider;
    }
}