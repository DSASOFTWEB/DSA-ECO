<?php

namespace App\Repositories\Eloquent;

use App\Models\Contrato;
use App\Repositories\Contracts\ContratoRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

class ContratoRepository extends BaseRepository implements ContratoRepositoryInterface
{
    public function __construct(Contrato $model)
    {
        parent::__construct($model);
    }

    public function ativos(): LazyCollection
    {
        return $this->model->newQuery()->where('status', 'ativo')->lazyById(200);
    }

    public function ativosPorCliente(int $clienteId): Collection
    {
        return $this->model->where('cliente_id', $clienteId)->where('status', 'ativo')->get();
    }

    protected function aplicarFiltros(Builder $query, array $filtros): Builder
    {
        return $query
            ->when($filtros['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filtros['unidade_id'] ?? null, fn ($q, $v) => $q->where('unidade_id', $v))
            ->when($filtros['cliente_id'] ?? null, fn ($q, $v) => $q->where('cliente_id', $v));
    }
}
