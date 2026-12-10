<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IntegrationException;
use App\Exceptions\NegocioException;
use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\LicencaFatura;
use App\Services\LicencaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Painel do super admin (equipe DSA): lista as empresas clientes do SaaS,
 * define valor/vencimento da licença e dá baixa manual (+30 dias).
 * Protegido pelo middleware role:super_admin nas rotas.
 */
class LicencaEmpresaController extends Controller
{
    public function __construct(protected LicencaService $licencas) {}

    public function index(Request $request): View
    {
        $empresas = Empresa::query()
            ->when($request->string('busca')->trim()->value(), fn ($q, $busca) => $q->where(function ($q) use ($busca) {
                $q->where('nome', 'like', "%{$busca}%")->orWhere('cnpj', 'like', "%{$busca}%");
            }))
            ->orderByRaw('licenca_vence_em IS NULL')
            ->orderBy('licenca_vence_em')
            ->orderBy('nome')
            ->get();

        $situacoes = $empresas->mapWithKeys(fn (Empresa $e) => [$e->id => $this->licencas->situacao($e)]);

        if ($filtro = $request->string('situacao')->value()) {
            $empresas = $empresas->filter(fn (Empresa $e) => $situacoes[$e->id] === $filtro)->values();
        }

        $resumo = $situacoes->countBy();

        return view('licencas.index', compact('empresas', 'situacoes', 'resumo'));
    }

    public function edit(Empresa $empresa): View
    {
        $faturas = LicencaFatura::withoutGlobalScopes()
            ->with('registradoPor')
            ->where('empresa_id', $empresa->id)
            ->latest('id')
            ->limit(24)
            ->get();

        return view('licencas.edit', [
            'empresa' => $empresa,
            'situacao' => $this->licencas->situacao($empresa),
            'bloqueiaEm' => $this->licencas->bloqueiaEm($empresa),
            'faturas' => $faturas,
        ]);
    }

    public function update(Request $request, Empresa $empresa): RedirectResponse
    {
        $dados = $request->validate([
            'licenca_valor_mensal' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'licenca_vence_em' => ['nullable', 'date'],
            'licenca_dias_tolerancia' => ['required', 'integer', 'min:0', 'max:60'],
        ], [], [
            'licenca_valor_mensal' => 'valor mensal',
            'licenca_vence_em' => 'vencimento',
            'licenca_dias_tolerancia' => 'dias de tolerância',
        ]);

        $this->licencas->configurar(
            $empresa,
            filled($dados['licenca_valor_mensal'] ?? null) ? (float) $dados['licenca_valor_mensal'] : null,
            $dados['licenca_vence_em'] ?? null,
            (int) $dados['licenca_dias_tolerancia'],
        );

        return redirect()->route('licencas.edit', $empresa)->with('sucesso', 'Licença atualizada.');
    }

    public function baixaManual(Request $request, Empresa $empresa): RedirectResponse
    {
        $dados = $request->validate([
            'forma_pagamento' => ['required', 'in:pix_manual,dinheiro,transferencia,boleto,cartao,cortesia'],
            'observacoes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $fatura = $this->licencas->confirmarPagamento(
                $this->licencas->faturaAberta($empresa),
                $dados['forma_pagamento'],
                usuarioId: $request->user()->id,
                observacoes: $dados['observacoes'] ?? null,
            );
        } catch (NegocioException $e) {
            return back()->with('erro', $e->getMessage());
        }

        return back()->with('sucesso', 'Pagamento registrado. Licença válida até '.$fatura->licenca_ate->format('d/m/Y').'.');
    }

    public function gerarPix(Empresa $empresa): RedirectResponse
    {
        try {
            $this->licencas->gerarPix($this->licencas->faturaAberta($empresa));
        } catch (NegocioException|IntegrationException $e) {
            return back()->with('erro', 'Não foi possível gerar o Pix: '.$e->getMessage());
        }

        return back()->with('sucesso', 'Pix gerado — copie o código abaixo e envie ao cliente.');
    }
}
