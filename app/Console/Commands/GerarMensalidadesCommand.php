<?php

namespace App\Console\Commands;

use App\Services\MensalidadeService;
use Illuminate\Console\Command;

class GerarMensalidadesCommand extends Command
{
    protected $signature = 'mensalidades:gerar';

    protected $description = 'Garante as parcelas do ano corrente (até dezembro) para todo contrato ativo — na virada do ano gera as 12 do novo ano';

    public function handle(MensalidadeService $mensalidadeService): int
    {
        $geradas = $mensalidadeService->gerarParcelasDoAnoParaAtivos();

        $this->info("Parcelas geradas: {$geradas}");

        return self::SUCCESS;
    }
}
