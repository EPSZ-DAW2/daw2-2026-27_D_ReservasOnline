<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;
use yii\data\ArrayDataProvider;

class BuscadorForm extends Model
{
    public $q = '';
    public $tipo = 'todos';
    public $id_sector = '';
    public $ciudad = '';
    public $id_negocio = '';
    public $fecha = '';
    public $hora = '';
    public $personas = '';
    public $precio_min = '';
    public $precio_max = '';
    public $solo_disponibles = 0;
    public $perPage = 10;

    public function formName(): string
    {
        return '';
    }

    public function rules(): array
    {
        return [
            [['q', 'ciudad', 'fecha', 'hora', 'perPage'], 'trim'],
            [['tipo'], 'in', 'range' => ['todos', 'servicios', 'ubicaciones', 'eventos']],
            [['id_sector', 'id_negocio', 'personas'], 'integer', 'min' => 1],
            [['precio_min', 'precio_max'], 'number', 'min' => 0],
            [['solo_disponibles'], 'boolean'],
        ];
    }

    public function tieneFiltrosActivos(): bool
    {
        return $this->q !== '' || $this->tipo !== 'todos' || $this->id_sector !== ''
            || $this->ciudad !== '' || $this->id_negocio !== '' || $this->fecha !== ''
            || $this->hora !== '' || $this->personas !== '' || $this->precio_min !== ''
            || $this->precio_max !== '' || (int)$this->solo_disponibles === 1;
    }

    public function getFiltrosActivosResumen(): array
    {
        $chips = [];
        if ($this->q !== '') $chips['Búsqueda'] = $this->q;
        if ($this->tipo !== 'todos') $chips['Tipo'] = ucfirst($this->tipo);
        if ($this->ciudad !== '') $chips['Ciudad'] = $this->ciudad;
        if ($this->id_sector !== '' && ($s = Sector::findOne($this->id_sector))) $chips['Sector'] = $s->nombre;
        if ($this->id_negocio !== '' && ($n = Negocio::findOne($this->id_negocio))) $chips['Ubicación'] = $n->nombre;
        if ($this->fecha !== '') $chips['Fecha'] = $this->fecha;
        if ($this->hora !== '') $chips['Hora'] = $this->hora;
        if ($this->personas !== '') $chips['Personas'] = $this->personas . '+';
        if ($this->precio_min !== '') $chips['Precio mín.'] = $this->precio_min . ' €';
        if ($this->precio_max !== '') $chips['Precio máx.'] = $this->precio_max . ' €';
        if ((int)$this->solo_disponibles === 1) $chips['Estado'] = 'Solo disponibles';
        return $chips;
    }

    public function buscar(): ArrayDataProvider
    {
        $resultados = [];

        if ($this->tipo === 'todos' || $this->tipo === 'servicios') {
            $sq = Servicio::find()->joinWith(['negocio n'])->with(['negocio.sector', 'recursos'])
                ->where(['servicio.activo' => 1, 'n.activo' => 1]);
            if ($this->q !== '') {
                $sq->andWhere(['or', ['like', 'servicio.nombre', $this->q], ['like', 'servicio.descripcion', $this->q], ['like', 'n.nombre', $this->q], ['like', 'n.ciudad', $this->q]]);
            }
            if ($this->id_sector !== '') $sq->andWhere(['n.id_sector' => (int)$this->id_sector]);
            if ($this->id_negocio !== '') $sq->andWhere(['n.id_negocio' => (int)$this->id_negocio]);
            if ($this->ciudad !== '') $sq->andWhere(['like', 'n.ciudad', $this->ciudad]);
            if ($this->precio_min !== '') $sq->andWhere(['>=', 'servicio.precio', (float)$this->precio_min]);
            if ($this->precio_max !== '') $sq->andWhere(['<=', 'servicio.precio', (float)$this->precio_max]);

            foreach ($sq->all() as $s) {
                if ($this->personas !== '' && $s->getAforoMaximo() < (int)$this->personas) continue;
                $resultados[] = ['tipo' => 'servicio', 'modelo' => $s];
            }
        }

        if ($this->tipo === 'todos' || $this->tipo === 'ubicaciones') {
            $nq = Negocio::find()->with(['sector', 'serviciosActivos', 'recursos'])->where(['activo' => 1]);
            if ($this->q !== '') {
                $nq->andWhere(['or', ['like', 'nombre', $this->q], ['like', 'descripcion', $this->q], ['like', 'ciudad', $this->q], ['like', 'direccion', $this->q]]);
            }
            if ($this->id_sector !== '') $nq->andWhere(['id_sector' => (int)$this->id_sector]);
            if ($this->id_negocio !== '') $nq->andWhere(['id_negocio' => (int)$this->id_negocio]);
            if ($this->ciudad !== '') $nq->andWhere(['like', 'ciudad', $this->ciudad]);

            foreach ($nq->all() as $n) {
                if ($this->personas !== '' && $n->getAforoTotal() < (int)$this->personas) continue;
                $resultados[] = ['tipo' => 'ubicacion', 'modelo' => $n];
            }
        }

        if ($this->tipo === 'todos' || $this->tipo === 'eventos') {
            $eq = Evento::find()->joinWith(['negocio n'])->with(['negocio.sector'])
                ->where(['evento.activo' => 1, 'n.activo' => 1])
                ->andWhere(['>=', 'evento.fecha_fin', date('Y-m-d H:i:s')]);
            if ($this->q !== '') {
                $eq->andWhere(['or', ['like', 'evento.titulo', $this->q], ['like', 'evento.descripcion', $this->q], ['like', 'n.nombre', $this->q]]);
            }
            if ($this->id_sector !== '') $eq->andWhere(['n.id_sector' => (int)$this->id_sector]);
            if ($this->id_negocio !== '') $eq->andWhere(['evento.id_negocio' => (int)$this->id_negocio]);
            if ($this->ciudad !== '') $eq->andWhere(['like', 'n.ciudad', $this->ciudad]);
            if ($this->fecha !== '') $eq->andWhere(['>=', 'evento.fecha_inicio', $this->fecha . ' ' . ($this->hora !== '' ? $this->hora . ':00' : '00:00:00')]);
            if ($this->precio_min !== '') $eq->andWhere(['>=', 'evento.precio_entrada', (float)$this->precio_min]);
            if ($this->precio_max !== '') $eq->andWhere(['<=', 'evento.precio_entrada', (float)$this->precio_max]);

            foreach ($eq->all() as $e) {
                if ((int)$this->solo_disponibles === 1 && !$e->estaAbiertoInscripcion()) continue;
                if ($this->personas !== '' && $e->getPlazasDisponibles() < (int)$this->personas) continue;
                $resultados[] = ['tipo' => 'evento', 'modelo' => $e];
            }
        }

        $pagination = ($this->perPage === 'all') ? false : ['pageSize' => in_array((int)$this->perPage, [10,25,50,75,100], true) ? (int)$this->perPage : 10];
        return new ArrayDataProvider(['allModels' => $resultados, 'pagination' => $pagination]);
    }
}
