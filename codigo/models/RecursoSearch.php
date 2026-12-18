<?php

namespace app\models;

<<<<<<< HEAD
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Recurso;
=======
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Query;
>>>>>>> cambios-modelos-controladores

/**
 * RecursoSearch represents the model behind the search form of `app\models\Recurso`.
 */
class RecursoSearch extends Recurso
{
<<<<<<< HEAD
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_recurso', 'id_negocio', 'capacidad', 'activo'], 'integer'],
            [['nombre', 'tipo', 'descripcion'], 'safe'],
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
        $query = Recurso::find();

        // add conditions that should always apply here
=======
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
>>>>>>> cambios-modelos-controladores

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
<<<<<<< HEAD
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id_recurso' => $this->id_recurso,
            'id_negocio' => $this->id_negocio,
            'capacidad' => $this->capacidad,
            'activo' => $this->activo,
        ]);

        $query->andFilterWhere(['like', 'nombre', $this->nombre])
            ->andFilterWhere(['like', 'tipo', $this->tipo])
            ->andFilterWhere(['like', 'descripcion', $this->descripcion]);

        return $dataProvider;
    }
}
=======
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
>>>>>>> cambios-modelos-controladores
