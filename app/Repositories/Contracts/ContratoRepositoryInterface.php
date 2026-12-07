<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

interface ContratoRepositoryInterface extends RepositoryInterface
{
    /**
     * Todos os contratos ativos, em lotes — usado pelo job diário que
     * garante as parcelas do ano corrente de cada contrato.
     */
    public function ativos(): LazyCollection;

    public function ativosPorCliente(int $clienteId): Collection;
}
