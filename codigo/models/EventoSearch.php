<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * EventoSearch represents the model behind the search form of `app\models\Evento`.
 */
class EventoSearch extends Evento
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_evento', 'id_negocio', 'aforo_total', 'activo'], 'integer'],
            [['titulo', 'slug', 'descripcion', 'fecha_inicio', 'fecha_fin', 'cartel_url'], 'safe'],
            [['precio_entrada'], 'number'],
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
    public function search($params,$formName = null)
    {
        $query = Evento::find()->alias('evento')->joinWith('negocio');
        $usuario = Yii::$app->user->identity;

        if ($usuario !== null && $usuario->esAdministrador()) { 
            // El administrador ve todos los eventos 
        } elseif ($usuario !== null && $usuario->esGestor()) {$query->andWhere([
                'or',
                ['evento.activo' => Evento::ACTIVO, 'negocio.activo' => 1],
                ['negocio.id_usuario_gestor' => (int) $usuario->id_usuario],
            ]);
        } else {
            // Invitados, clientes, patrocinadores y demás perfiles ven solo eventos y negocios activos
            $query->andWhere([
                'evento.activo' => Evento::ACTIVO,
                'negocio.activo' => 1,
            ]);
        }

        // Prefijar ordenación con "evento." para evitar ambigüedad en id_negocio, slug, descripcion o activo
        $sortAttributes = [];
        foreach ($this->attributes() as$attr) {
            $sortAttributes[$attr] = [
                'asc' => ["evento.$attr" => SORT_ASC],
                'desc' => ["evento.$attr" => SORT_DESC],
            ];
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => $sortAttributes,
                'defaultOrder' => ['fecha_inicio' => SORT_DESC],
            ],
        ]);

        $this->load($params,$formName);

        if (!$this->validate()) {$query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'evento.id_evento' => $this->id_evento,
            'evento.id_negocio' => $this->id_negocio,
            'evento.aforo_total' => $this->aforo_total,
            'evento.precio_entrada' => $this->precio_entrada,
            'evento.activo' => $this->activo,
        ]);

        $query->andFilterWhere(['like', 'evento.titulo',$this->titulo])
            ->andFilterWhere(['like', 'evento.slug', $this->slug])
            ->andFilterWhere(['like', 'evento.descripcion', $this->descripcion])
            ->andFilterWhere(['like', 'evento.fecha_inicio', $this->fecha_inicio])
            ->andFilterWhere(['like', 'evento.fecha_fin', $this->fecha_fin])
            ->andFilterWhere(['like', 'evento.cartel_url', $this->cartel_url]);

        return $dataProvider;
    }
}