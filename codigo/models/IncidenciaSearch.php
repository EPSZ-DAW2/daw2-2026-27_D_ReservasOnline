<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * IncidenciaSearch represents the model behind the search form of `app\models\Incidencia`.
 */
class IncidenciaSearch extends Incidencia
{
    public function rules()
    {
        return [
            [['fecha_hora', 'clase', 'texto', 'fecha_lectura', 'fecha_aceptacion_moderador'],
                'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_incidencia', 'id_usuario_origen', 'id_usuario_destino', 'id_negocio', 'id_reserva', 'id_comentario'], 'integer'],
            [['fecha_hora', 'clase', 'texto', 'fecha_lectura', 'fecha_aceptacion_moderador'], 'string'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Incidencia::find()->with(['usuarioOrigen', 'usuarioDestino', 'negocio']);
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1');
        } elseif (!$usuario->esAdministrador()) {
            $query->andWhere([
                'or',
                ['id_usuario_destino' => (int) $usuario->id_usuario],
                ['id_usuario_origen' => (int) $usuario->id_usuario],
            ]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['fecha_hora' => SORT_DESC]],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id_incidencia' => $this->id_incidencia,
            'clase' => $this->clase,
            'id_usuario_origen' => $this->id_usuario_origen,
            'id_usuario_destino' => $this->id_usuario_destino,
            'id_negocio' => $this->id_negocio,
            'id_reserva' => $this->id_reserva,
            'id_comentario' => $this->id_comentario,
        ]);

        $query->andFilterWhere(['like', 'texto', $this->texto])
            ->andFilterWhere(['like', 'fecha_hora', $this->fecha_hora])
            ->andFilterWhere(['like', 'fecha_lectura', $this->fecha_lectura])
            ->andFilterWhere(['like', 'fecha_aceptacion_moderador', $this->fecha_aceptacion_moderador]);

        return $dataProvider;
    }
}