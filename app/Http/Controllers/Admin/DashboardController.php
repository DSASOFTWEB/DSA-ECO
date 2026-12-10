<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RelatorioService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function __invoke(RelatorioService $relatorioService): View|RedirectResponse
    {
        // Super admin da DSA não pertence a nenhuma empresa: não há KPIs de
        // parque para mostrar — a "home" dele é o painel de licenças.
        if (! auth()->user()->empresa_id && auth()->user()->hasRole('super_admin')) {
            return redirect()->route('licencas.index');
        }

        $kpis = $relatorioService->kpisDashboard();
        $resumoFinanceiro = $relatorioService->resumoFinanceiroMensal();
        $inadimplenciaPorUnidade = $relatorioService->inadimplenciaPorUnidade();
        $entradasPorHora = $relatorioService->entradasPorHoraHoje();
        $velasCaixa = $relatorioService->velasCaixa();
        $entradasPorTipoEntrada = $relatorioService->entradasHojePorTipoEntrada();

        return view('dashboard', compact('kpis', 'resumoFinanceiro', 'inadimplenciaPorUnidade', 'entradasPorHora', 'velasCaixa', 'entradasPorTipoEntrada'));
    }
}
