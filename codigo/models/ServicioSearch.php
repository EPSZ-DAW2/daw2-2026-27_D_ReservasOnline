<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Servicio;

/**
 * ServicioSearch represents the model behind the search form of `app\models\Servicio`.
 */
class ServicioSearch extends Servicio
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_servicio', 'id_negocio', 'duracion_minutos', 'requiere_fianza', 'activo'], 'integer'],
            [['nombre', 'descripcion'], 'safe'],
            [['precio', 'importe_fianza'], 'number'],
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
        $query = Servicio::find();

        // Filtro por rol: el gestor solo ve servicios de sus negocios; el admin ve todos
        $usuario = Yii::$app->user->identity;
        if ($usuario === null) {
            $query->where('0=1');
        } elseif ($usuario->esGestor()) {
            $query->joinWith('negocio')
                  ->andWhere(['negocio.id_usuario_gestor' => $usuario->id_usuario]);
        } elseif (!$usuario->esAdministrador()) {
            $query->where('0=1');
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['servicio.nombre' => SORT_ASC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Todas las columnas prefijadas con "servicio." para evitar ambigüedad con "negocio"
        $query->andFilterWhere([
            'servicio.id_servicio' => $this->id_servicio,
            'servicio.id_negocio' => $this->id_negocio,
            'servicio.duracion_minutos' => $this->duracion_minutos,
            'servicio.precio' => $this->precio,
            'servicio.requiere_fianza' => $this->requiere_fianza,
            'servicio.importe_fianza' => $this->importe_fianza,
            'servicio.activo' => $this->activo,
        ]);

        $query->andFilterWhere(['like', 'servicio.nombre', $this->nombre])
            ->andFilterWhere(['like', 'servicio.descripcion', $this->descripcion]);

        return $dataProvider;
    }
}