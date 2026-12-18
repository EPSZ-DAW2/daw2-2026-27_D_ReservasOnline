<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * NegocioSearch represents the model behind the search form of `app\models\Negocio`.
 */
class NegocioSearch extends Negocio
{
    public function rules()
    {
        $textos = ['nombre', 'slug', 'descripcion', 'direccion', 'ciudad', 'codigo_postal', 'telefono', 'email_contacto', 'fecha_creacion'];

        return [
            [$textos, 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_negocio', 'id_usuario_gestor', 'id_sector', 'margen_cancelacion', 'activo'], 'integer'],
            [$textos, 'string'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Negocio::find()->with('sector');
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->andWhere(['negocio.activo' => Negocio::ACTIVO]);
        } elseif ($usuario->esGestor()) {
            $query->andWhere([
                'or',
                ['negocio.activo' => Negocio::ACTIVO],
                ['negocio.id_usuario_gestor' => (int) $usuario->id_usuario],
            ]);
        } elseif (!$usuario->esAdministrador()) {
            $query->andWhere(['negocio.activo' => Negocio::ACTIVO]);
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
            'negocio.id_negocio' => $this->id_negocio,
            'negocio.id_usuario_gestor' => $this->id_usuario_gestor,
            'negocio.id_sector' => $this->id_sector,
            'negocio.margen_cancelacion' => $this->margen_cancelacion,
            'negocio.activo' => $this->activo,
        ]);

        $query->andFilterWhere(['like', 'negocio.nombre', $this->nombre])
            ->andFilterWhere(['like', 'negocio.slug', $this->slug])
            ->andFilterWhere(['like', 'negocio.descripcion', $this->descripcion])
            ->andFilterWhere(['like', 'negocio.direccion', $this->direccion])
            ->andFilterWhere(['like', 'negocio.ciudad', $this->ciudad])
            ->andFilterWhere(['like', 'negocio.codigo_postal', $this->codigo_postal])
            ->andFilterWhere(['like', 'negocio.telefono', $this->telefono])
            ->andFilterWhere(['like', 'negocio.email_contacto', $this->email_contacto])
            ->andFilterWhere(['like', 'negocio.fecha_creacion', $this->fecha_creacion]);

        return $dataProvider;
    }
}