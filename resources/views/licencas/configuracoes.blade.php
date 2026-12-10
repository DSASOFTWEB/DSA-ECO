@extends('layouts.app')

@section('titulo', 'Configurações do SaaS')

@section('conteudo')
    <div class="mb-4">
        <a href="{{ route('licencas.index') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-400">← Voltar para as licenças</a>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:col-span-2">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Conta que recebe as licenças</h3>
            <p class="mb-5 mt-1 text-sm text-gray-500">O Pix que as empresas pagam pela licença do sistema cai nesta conta Mercado Pago.</p>

            <div class="mb-5 rounded-lg p-3 text-sm
                {{ $temToken ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300' : ($usaEnv ? 'bg-sky-50 text-sky-800 dark:bg-sky-500/10 dark:text-sky-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300') }}">
                @if ($temToken)
                    Access Token configurado (termina em <strong>…{{ $finalToken }}</strong>).
                    Webhook secret: <strong>{{ $temSecret ? 'configurado' : 'não configurado' }}</strong>.
                @elseif ($usaEnv)
                    Nenhum token salvo aqui — usando o MERCADOPAGO_ACCESS_TOKEN do arquivo .env.
                @else
                    Nenhum token configurado. O Pix da licença não funciona até você salvar o Access Token.
                @endif
            </div>

            <form method="POST" action="{{ route('licencas.configuracoes.salvar') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Access Token (produção)</label>
                    <input type="password" name="mercadopago_access_token" autocomplete="off"
                           placeholder="{{ $temToken ? '•••••••••• (já configurado — deixe em branco para manter)' : 'APP_USR-...' }}"
                           class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Assinatura secreta do webhook</label>
                    <input type="password" name="mercadopago_webhook_secret" autocomplete="off"
                           placeholder="{{ $temSecret ? '•••••••••• (já configurado — deixe em branco para manter)' : 'chave secreta das notificações' }}"
                           class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div class="flex flex-wrap gap-3">
                    <button class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-semibold text-white hover:bg-brand-600">Salvar</button>
                </div>
            </form>

            <div class="mt-5 flex flex-wrap gap-3 border-t border-gray-100 pt-5 dark:border-gray-800">
                <form method="POST" action="{{ route('licencas.configuracoes.testar') }}">
                    @csrf
                    <button class="h-11 rounded-lg border border-emerald-300 px-5 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 dark:border-emerald-500/40 dark:text-emerald-300 dark:hover:bg-emerald-500/10">Testar conexão</button>
                </form>
                @if ($temToken)
                    <form method="POST" action="{{ route('licencas.configuracoes.salvar') }}" onsubmit="return confirm('Remover as credenciais salvas?')">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="remover" value="1">
                        <button class="h-11 rounded-lg px-4 text-sm font-medium text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10">Remover credenciais</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:col-span-2">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Novos cadastros pelo site</h3>
            <p class="mb-5 mt-1 text-sm text-gray-500">Toda empresa que se cadastra sozinha já entra no seu controle com estes valores. Depois você ajusta cada uma em "Gerenciar".</p>

            <form method="POST" action="{{ route('licencas.padroes.salvar') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Mensalidade padrão (R$)</label>
                    <input type="number" step="0.01" min="0" name="valor_padrao" value="{{ old('valor_padrao', $padroes['valor']) }}" placeholder="ex.: 199.90" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Dias de teste grátis</label>
                    <input type="number" min="0" max="365" name="dias_teste" value="{{ old('dias_teste', $padroes['dias_teste']) }}" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Dias de tolerância</label>
                    <input type="number" min="0" max="60" name="tolerancia_padrao" value="{{ old('tolerancia_padrao', $padroes['tolerancia']) }}" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-3">
                    <p class="text-xs text-gray-500">
                        @if (! $padroes['valor'])
                            <span class="font-medium text-amber-600">Sem mensalidade padrão, a empresa nova não consegue gerar o Pix quando o teste acabar.</span>
                        @else
                            Ex.: cadastro hoje → teste até {{ now()->addDays($padroes['dias_teste'])->format('d/m/Y') }}, depois R$ {{ number_format($padroes['valor'], 2, ',', '.') }}/mês.
                        @endif
                    </p>
                    <button class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-semibold text-white hover:bg-brand-600">Salvar padrões</button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:col-start-3 lg:row-start-1">
            <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">Onde pegar</h3>
            <ol class="list-decimal space-y-2 pl-4 text-gray-600 dark:text-gray-400">
                <li>Acesse <strong>mercadopago.com.br/developers</strong> → <em>Suas integrações</em> → sua aplicação.</li>
                <li>Em <em>Credenciais de produção</em>, copie o <strong>Access Token</strong> (começa com APP_USR-).</li>
                <li>Em <em>Webhooks</em>, cadastre a URL abaixo, marque o evento <strong>Pagamentos</strong> e copie a <strong>assinatura secreta</strong>.</li>
            </ol>
            <label class="mb-1 mt-4 block text-xs font-medium text-slate-500">URL do webhook</label>
            <code class="block break-all rounded bg-gray-100 p-2 text-xs dark:bg-gray-800">{{ route('webhooks.mercadopago') }}</code>
            <p class="mt-2 text-xs text-gray-500">Em produção a URL precisa ser o domínio público (https), não localhost.</p>
        </div>
    </div>
@endsection
