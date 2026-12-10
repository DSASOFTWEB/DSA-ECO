<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IntegrationException;
use App\Exceptions\NegocioException;
use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\LicencaFatura;
use App\Models\PlataformaConfiguracao;
use App\Services\Integrations\MercadoPagoService;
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

        $pagantes = LicencaFatura::withoutGlobalScopes()->where('status', 'pago')->distinct()->pluck('empresa_id')->flip();
        $emTeste = $empresas->filter(fn (Empresa $e) => $e->trial_termina_em && ! isset($pagantes[$e->id]))->pluck('id')->flip();
        $novas = $empresas->filter(fn (Empresa $e) => $e->created_at?->gte(now()->subDays(7)))->pluck('id')->flip();

        $resumo = $situacoes->countBy()->put('novas', $novas->count());

        if ($filtro = $request->string('situacao')->value()) {
            $empresas = $empresas->filter(fn (Empresa $e) => $filtro === 'novas'
                ? isset($novas[$e->id])
                : $situacoes[$e->id] === $filtro)->values();
        }

        return view('licencas.index', compact('empresas', 'situacoes', 'resumo', 'emTeste', 'novas'));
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

    /** Conta Mercado Pago da DSA, que recebe o Pix das licenças. */
    public function configuracoes(): View
    {
        $token = PlataformaConfiguracao::obter('mercadopago.access_token');

        return view('licencas.configuracoes', [
            'temToken' => filled($token),
            'temSecret' => filled(PlataformaConfiguracao::obter('mercadopago.webhook_secret')),
            'usaEnv' => blank($token) && filled(config('mercadopago.access_token')),
            'finalToken' => $token ? substr($token, -6) : null,
            'padroes' => $this->licencas->padroesNovoCadastro(),
        ]);
    }

    public function salvarPadroes(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'valor_padrao' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'dias_teste' => ['required', 'integer', 'min:0', 'max:365'],
            'tolerancia_padrao' => ['required', 'integer', 'min:0', 'max:60'],
        ], [], ['valor_padrao' => 'mensalidade padrão', 'dias_teste' => 'dias de teste', 'tolerancia_padrao' => 'tolerância']);

        PlataformaConfiguracao::definir('licenca.valor_padrao', filled($dados['valor_padrao'] ?? null) ? (string) $dados['valor_padrao'] : null);
        PlataformaConfiguracao::definir('licenca.dias_teste', (string) $dados['dias_teste']);
        PlataformaConfiguracao::definir('licenca.tolerancia_padrao', (string) $dados['tolerancia_padrao']);

        return back()->with('sucesso', 'Padrões para novos cadastros salvos.');
    }

    public function salvarConfiguracoes(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'mercadopago_access_token' => ['nullable', 'string', 'max:255'],
            'mercadopago_webhook_secret' => ['nullable', 'string', 'max:255'],
            'remover' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('remover')) {
            PlataformaConfiguracao::definir('mercadopago.access_token', null);
            PlataformaConfiguracao::definir('mercadopago.webhook_secret', null);

            return back()->with('sucesso', 'Credenciais removidas. O sistema volta a usar as do .env (se houver).');
        }

        // Campo em branco = manter o valor já salvo.
        foreach (['access_token', 'webhook_secret'] as $campo) {
            if (filled($dados["mercadopago_{$campo}"] ?? null)) {
                PlataformaConfiguracao::definir("mercadopago.{$campo}", trim($dados["mercadopago_{$campo}"]));
            }
        }

        return back()->with('sucesso', 'Mercado Pago da DSA salvo.');
    }

    public function testarMercadoPago(): RedirectResponse
    {
        try {
            $conta = MercadoPagoService::plataforma()->contaAtual();
        } catch (\Throwable $e) {
            return back()->with('erro', 'Token recusado pelo Mercado Pago: '.\Illuminate\Support\Str::limit($e->getMessage(), 180));
        }

        $nome = trim(($conta['first_name'] ?? '').' '.($conta['last_name'] ?? '')) ?: ($conta['nickname'] ?? 'conta');

        return back()->with('sucesso', "Conexão OK — conta {$nome} ({$conta['email']}) · ID {$conta['id']}.");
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
