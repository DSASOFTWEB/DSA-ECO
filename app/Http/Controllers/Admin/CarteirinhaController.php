<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IntegrationException;
use App\Http\Controllers\Controller;
use App\Mail\CarteirinhaMail;
use App\Models\Carteirinha;
use App\Services\CarteirinhaService;
use App\Services\Integrations\EvolutionApiService;
use App\Services\Relatorios\CarteirinhaPdfExport;
use App\Support\Telefone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Support\EmailEmpresa;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class CarteirinhaController extends Controller
{
    public function __construct(protected CarteirinhaService $carteirinhaService) {}

    public function index(): View
    {
        $this->authorize('viewAny', Carteirinha::class);

        $carteirinhas = Carteirinha::with(['cliente.carteirinha', 'cliente.dependentes.carteirinha', 'dependente.cliente.carteirinha', 'dependente.cliente.dependentes.carteirinha'])
            ->tap(fn ($q) => $this->escopoPorEmpresa($q, request()->user()->empresa_id))
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->when(request('codigo'), fn ($q, $v) => $q->where('codigo', 'like', "%{$v}%"))
            ->when(request('tipo') === 'titular', fn ($q) => $q->whereNotNull('cliente_id'))
            ->when(request('tipo') === 'dependente', fn ($q) => $q->whereNotNull('dependente_id'))
            ->when(request('busca'), function ($q, $v) {
                $cpfLimpo = preg_replace('/\D/', '', $v);

                $porNomeOuCpf = function ($query) use ($v, $cpfLimpo) {
                    $query->where('nome', 'like', "%{$v}%");

                    if ($cpfLimpo !== '') {
                        $query->orWhere('cpf', 'like', "%{$cpfLimpo}%");
                    }
                };

                // Achou o titular: traz também as carteirinhas dos dependentes
                // dele, para imprimir a família toda de uma vez.
                $q->where(function ($qq) use ($porNomeOuCpf) {
                    $qq->whereHas('cliente', $porNomeOuCpf)
                        ->orWhereHas('dependente', $porNomeOuCpf)
                        ->orWhereHas('dependente.cliente', $porNomeOuCpf);
                });
            })
            // Na busca, agrupa por família: titular primeiro, dependentes logo abaixo.
            ->when(request('busca'), fn ($q) => $q
                ->orderByRaw('COALESCE(carteirinhas.cliente_id, (SELECT d.cliente_id FROM dependentes d WHERE d.id = carteirinhas.dependente_id))')
                ->orderByRaw('carteirinhas.cliente_id IS NULL')
                ->orderBy('carteirinhas.id'),
                fn ($q) => $q->latest())
            ->paginate(20)
            ->withQueryString();

        $whatsappIntegrado = $this->whatsappDaEmpresa()->configurada();

        return view('carteirinhas.index', compact('carteirinhas', 'whatsappIntegrado'));
    }

    public function show(Carteirinha $carteirinha): View
    {
        $this->authorize('view', $carteirinha);

        $carteirinha->load(['cliente.carteirinha', 'cliente.dependentes.carteirinha', 'dependente.cliente.carteirinha', 'dependente.cliente.dependentes.carteirinha', 'acessos' => fn ($q) => $q->latest('registrado_em')->limit(30)]);

        $whatsappIntegrado = $this->whatsappDaEmpresa()->configurada();

        return view('carteirinhas.show', compact('carteirinha', 'whatsappIntegrado'));
    }

    public function qrcode(Carteirinha $carteirinha): Response
    {
        $this->authorize('view', $carteirinha);

        $caminho = $this->carteirinhaService->gerarImagemQrCode($carteirinha);

        return response(\Illuminate\Support\Facades\Storage::disk('public')->get($caminho))
            ->header('Content-Type', 'image/png');
    }

    public function imprimir(Carteirinha $carteirinha, CarteirinhaPdfExport $export): Response
    {
        $this->authorize('view', $carteirinha);

        return $export->gerar(collect([$carteirinha]))->stream("carteirinha-{$carteirinha->codigo}.pdf");
    }

    public function imprimirLote(Request $request, CarteirinhaPdfExport $export): Response
    {
        $this->authorize('viewAny', Carteirinha::class);

        $ids = array_filter(explode(',', (string) $request->query('ids', '')));

        if (empty($ids)) {
            abort(404);
        }

        $carteirinhas = Carteirinha::whereIn('id', $ids)
            ->tap(fn ($q) => $this->escopoPorEmpresa($q, $request->user()->empresa_id))
            ->get();

        return $export->gerar($carteirinhas)->stream('carteirinhas-lote.pdf');
    }

    /**
     * Envia a carteirinha (ou a da família inteira) pelo WhatsApp: com a
     * Evolution API configurada vai o PDF como arquivo; sem ela, abre o
     * WhatsApp com a mensagem e um link temporário (7 dias) para o PDF.
     */
    /**
     * Envia a carteirinha (ou a da família) como PDF pelo WhatsApp da
     * empresa (Evolution API). Só pela API: sem ela configurada, ou se o
     * envio falhar, avisa o motivo — não abre o WhatsApp do computador.
     */
    public function enviarWhatsapp(Request $request, Carteirinha $carteirinha, CarteirinhaPdfExport $export): RedirectResponse
    {
        $this->authorize('view', $carteirinha);
        $whatsapp = $this->whatsappDaEmpresa();
        if (! $whatsapp->configurada()) {
            return back()->with('erro', 'WhatsApp da empresa (Evolution API) não configurado. Configure em Minha Empresa → aba Gerencial.');
        }

        $dados = $request->validate([
            'telefone' => ['required', 'string', 'max:20'],
            'familia' => ['sometimes', 'boolean'],
        ]);

        $numero = Telefone::paraWhatsapp($dados['telefone']);
        if (! $numero) {
            return back()->with('erro', 'Informe o WhatsApp com DDD, ex.: (83) 99999-9999.');
        }

        $familia = $request->boolean('familia');
        $cartoes = $this->cartoesParaEnvio($carteirinha, $familia);
        $titular = $carteirinha->titular();
        $nome = (string) ($titular?->nome ?? 'cliente');
        $empresa = $titular instanceof \App\Models\Dependente ? $titular->cliente?->empresa : $titular?->empresa;
        $primeiroNome = ucfirst(mb_strtolower((string) strtok($nome, ' ')));

        $mensagem = "Olá, {$primeiroNome}! "
            .($cartoes->count() > 1 ? 'Seguem as carteirinhas da sua família' : 'Segue a sua carteirinha')
            .($empresa ? " — {$empresa->nome}" : '')
            .'. Apresente o QR Code na entrada.';
        $arquivo = ($cartoes->count() > 1 ? 'Carteirinhas - ' : 'Carteirinha - ').Str::of($nome)->ascii()->replaceMatches('/[^A-Za-z0-9 ]/', '')->squish().'.pdf';

        try {
            $whatsapp->enviarDocumento($numero, base64_encode($export->gerar($cartoes)->output()), $arquivo, 'application/pdf', $mensagem);
        } catch (IntegrationException $e) {
            report($e);

            return back()->with('erro', "Não foi possível enviar pelo WhatsApp para +{$numero}: {$e->getMessage()} Confira se o número tem WhatsApp e se a instância da Evolution está conectada.");
        }

        return back()->with('sucesso', ($cartoes->count() > 1 ? "{$cartoes->count()} carteirinhas enviadas" : 'Carteirinha enviada')." pelo WhatsApp para +{$numero}.");
    }

    /** Envia a carteirinha (ou a da família) como PDF anexo por e-mail. */
    public function enviarEmail(Request $request, Carteirinha $carteirinha, CarteirinhaPdfExport $export): RedirectResponse
    {
        $this->authorize('view', $carteirinha);

        $dados = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'familia' => ['sometimes', 'boolean'],
        ], [
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'E-mail inválido.',
        ]);

        $cartoes = $this->cartoesParaEnvio($carteirinha, $request->boolean('familia'));
        $titular = $carteirinha->titular();
        $nome = (string) ($titular?->nome ?? 'cliente');
        $empresa = $titular instanceof \App\Models\Dependente ? $titular->cliente?->empresa : $titular?->empresa;
        $arquivo = ($cartoes->count() > 1 ? 'Carteirinhas - ' : 'Carteirinha - ').Str::of($nome)->ascii()->replaceMatches('/[^A-Za-z0-9 ]/', '')->squish().'.pdf';

        try {
            EmailEmpresa::mailer($empresa)->to($dados['email'])->send(new CarteirinhaMail(
                ucfirst(mb_strtolower((string) strtok($nome, ' '))),
                $cartoes->count(),
                $empresa,
                $export->gerar($cartoes)->output(),
                $arquivo,
            ));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('erro', "Não foi possível enviar o e-mail para {$dados['email']}: {$e->getMessage()}");
        }

        $aviso = EmailEmpresa::emModoLog($empresa) ? ' (atenção: nenhum SMTP configurado — o e-mail só foi registrado no log. Configure em Minha Empresa → Gerencial → E-mail)' : '';

        return back()->with('sucesso', ($cartoes->count() > 1 ? "{$cartoes->count()} carteirinhas enviadas" : 'Carteirinha enviada')." por e-mail para {$dados['email']}.{$aviso}");
    }

    /** Instância de WhatsApp da empresa do usuário (cai no .env se ela não tiver a própria). */
    protected function whatsappDaEmpresa(): EvolutionApiService
    {
        return EvolutionApiService::paraEmpresa(\App\Models\Empresa::find(request()->user()?->empresa_id));
    }

    /** PDF aberto pelo link do WhatsApp (assinado, sem login, 7 dias). */
    public function compartilhada(Request $request, int $carteirinha, CarteirinhaPdfExport $export): Response
    {
        abort_unless($request->hasValidSignature(), 403);

        $carteirinha = Carteirinha::withoutGlobalScopes()->findOrFail($carteirinha);

        return $export->gerar($this->cartoesParaEnvio($carteirinha, $request->boolean('familia')))
            ->stream("carteirinha-{$carteirinha->codigo}.pdf");
    }

    /** A carteirinha, ou a do titular + as dos dependentes dele. */
    protected function cartoesParaEnvio(Carteirinha $carteirinha, bool $familia): \Illuminate\Support\Collection
    {
        if (! $familia) {
            return collect([$carteirinha]);
        }

        $cliente = $carteirinha->cliente ?? $carteirinha->dependente?->cliente;
        if (! $cliente) {
            return collect([$carteirinha]);
        }

        $cliente->loadMissing('carteirinha', 'dependentes.carteirinha');

        return collect([$cliente->carteirinha])
            ->merge($cliente->dependentes->pluck('carteirinha'))
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Carteirinha não tem empresa_id próprio — restringe pela empresa do
     * titular (cliente direto ou cliente do dependente), evitando que um
     * usuário monte uma URL com ids de outra empresa.
     */
    protected function escopoPorEmpresa($query, ?int $empresaId): void
    {
        $query->where(function ($q) use ($empresaId) {
            $q->whereHas('cliente', fn ($qq) => $qq->where('empresa_id', $empresaId))
                ->orWhereHas('dependente.cliente', fn ($qq) => $qq->where('empresa_id', $empresaId));
        });
    }

    public function bloquear(Request $request, Carteirinha $carteirinha): RedirectResponse
    {
        $this->authorize('bloquear', $carteirinha);

        $dados = $request->validate(['motivo_bloqueio' => ['required', 'string', 'max:255']]);

        $this->carteirinhaService->bloquear($carteirinha, $dados['motivo_bloqueio']);

        return back()->with('sucesso', 'Carteirinha bloqueada.');
    }

    public function desbloquear(Carteirinha $carteirinha): RedirectResponse
    {
        $this->authorize('bloquear', $carteirinha);

        $this->carteirinhaService->desbloquear($carteirinha);

        return back()->with('sucesso', 'Carteirinha desbloqueada.');
    }
}
