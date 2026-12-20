<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Query;

/**
 * RecursoSearch represents the model behind the search form of `app\models\Recurso`.
 */
class RecursoSearch extends Recurso
{
    public function rules()
    {
        $textos = ['nombre', 'tipo', 'descripcion'];

        return [
            [$textos, 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_recurso', 'id_negocio', 'capacidad', 'activo'], 'integer'],
            [$textos, 'string'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Recurso::find()
            ->alias('recurso')
            ->with(['negocio', 'servicios']);

        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            $query->where('0=1');
        } elseif ($usuario->esGestor()) {
            $negociosSubquery = (new Query())
                ->select('n.id_negocio')
                ->from(['n' => '{{%negocio}}'])
                ->where(['n.id_usuario_gestor' => (int) $usuario->id_usuario]);
            $query->andWhere(['recurso.id_negocio' => $negociosSubquery]);
        } elseif (!$usuario->esAdministrador()) {
            $query->where('0=1');
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'recurso.id_recurso' => $this->id_recurso,
            'recurso.id_negocio' => $this->id_negocio,
            'recurso.capacidad' => $this->capacidad,
            'recurso.activo' => $this->activo,
            'recurso.tipo' => $this->tipo,
        ]);

        $query->andFilterWhere(['like', 'recurso.nombre', $this->nombre])
            ->andFilterWhere(['like', 'recurso.descripcion', $this->descripcion]);

        return $dataProvider;
    }
}
