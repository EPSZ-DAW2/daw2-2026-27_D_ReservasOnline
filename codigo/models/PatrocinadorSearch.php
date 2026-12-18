<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * PatrocinadorSearch represents the model behind the search form of `app\models\Patrocinador`.
 */
class PatrocinadorSearch extends Patrocinador
{
    public function rules()
    {
        $textos = ['nif_cif', 'razon_social', 'telefono_comercial', 'web_url', 'fecha_alta'];

        return [
            [$textos, 'trim', 'skipOnEmpty' => true, 'skipOnArray' => true],
            [['id_patrocinador'], 'integer'],
            [$textos, 'string'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        $query = Patrocinador::find()->with('usuario');
        $usuario = Yii::$app->user->identity;

        if ($usuario === null) {
            $query->where('0=1');
        } elseif (!$usuario->esAdministrador()) {
            $query->andWhere(['patrocinador.id_patrocinador' => (int) $usuario->id_usuario]);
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
            'patrocinador.id_patrocinador' => $this->id_patrocinador,
        ]);

        $query->andFilterWhere(['like', 'patrocinador.nif_cif', $this->nif_cif])
            ->andFilterWhere(['like', 'patrocinador.razon_social', $this->razon_social])
            ->andFilterWhere(['like', 'patrocinador.telefono_comercial', $this->telefono_comercial])
            ->andFilterWhere(['like', 'patrocinador.web_url', $this->web_url])
            ->andFilterWhere(['like', 'patrocinador.fecha_alta', $this->fecha_alta]);

        return $dataProvider;
    }
}