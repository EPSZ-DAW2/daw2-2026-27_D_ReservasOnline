<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * ComentarioSearch represents the model behind the search form of `app\models\Comentario`.
 */
class ComentarioSearch extends Comentario
{
    public function rules()
    {
        return [
            [['id_comentario', 'id_negocio', 'id_reserva', 'id_usuario', 'id_comentario_padre', 'puntuacion', 'num_denuncias', 'bloqueado'], 'integer'],
            [['texto', 'fecha_primera_denuncia', 'motivo_bloqueo', 'fecha_creacion'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Comentario::find()->with(['usuario', 'negocio']);
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $negociosActivos = Negocio::find()->select('id_negocio')->where(['activo' => 1]);
            $query->andWhere(['bloqueado' => 0, 'id_negocio' => $negociosActivos]);
        } elseif (!$usuario->esAdministrador()) {
            $negociosActivos = Negocio::find()->select('id_negocio')->where(['activo' => 1]);
            $negociosGestor = Negocio::find()->select('id_negocio')->where(['id_usuario_gestor' => (int) $usuario->id_usuario]);
            $query->andWhere([
                'or',
                ['bloqueado' => 0, 'id_negocio' => $negociosActivos],
                ['bloqueado' => 0, 'id_negocio' => $negociosGestor],
                ['id_usuario' => (int) $usuario->id_usuario],
            ]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['fecha_creacion' => SORT_DESC]],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id_comentario' => $this->id_comentario,
            'id_negocio' => $this->id_negocio,
            'id_reserva' => $this->id_reserva,
            'id_usuario' => $this->id_usuario,
            'id_comentario_padre' => $this->id_comentario_padre,
            'puntuacion' => $this->puntuacion,
            'num_denuncias' => $this->num_denuncias,
            'bloqueado' => $this->bloqueado,
        ]);

        $query->andFilterWhere(['like', 'texto', $this->texto])
            ->andFilterWhere(['like', 'motivo_bloqueo', $this->motivo_bloqueo])
            ->andFilterWhere(['like', 'fecha_primera_denuncia', $this->fecha_primera_denuncia])
            ->andFilterWhere(['like', 'fecha_creacion', $this->fecha_creacion]);

        return $dataProvider;
    }
}