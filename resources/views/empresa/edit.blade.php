@extends('layouts.app')

@section('titulo', 'Dados da empresa')

@section('conteudo')
    @php
        $abas = [
            'geral' => ['rotulo' => 'Geral', 'icone' => 'building-2', 'campos' => ['nome', 'razao_social', 'cnpj', 'email', 'telefone', 'endereco', 'logo']],
            'fiscal' => ['rotulo' => 'Fiscal', 'icone' => 'receipt-text', 'campos' => [
                'ie', 'im', 'cnae', 'regime_tributario', 'aut_xml', 'codigo_municipio_ibge', 'codigo_servico_hospedagem_lc116',
                'codigo_tributacao_municipal_hospedagem', 'aliquota_iss_hospedagem', 'ambiente_nfe', 'csc', 'csc_id',
                'numero_serie_nfe', 'numero_serie_nfce', 'numero_serie_nfse', 'numero_ultima_nfe_producao',
                'numero_ultima_nfe_homologacao', 'numero_ultima_nfce_producao', 'numero_ultima_nfce_homologacao',
                'numero_ultima_nfse', 'nfse_provider', 'nfse_auth_mode', 'nfse_nacional_habilitado', 'token_nfse',
                'nfse_ws_user', 'nfse_ws_senha', 'nfse_ws_chave_acesso', 'token_ibpt', 'bluesoft_token',
                'certificado', 'certificado_senha', 'observacao_padrao_nfe', 'observacao_padrao_nfce',
            ]],
            'financeiro' => ['rotulo' => 'Financeiro', 'icone' => 'wallet', 'campos' => [
                'gateway_pix_provedor', 'gateway_pix_expiracao_minutos', 'mercadopago_access_token', 'mercadopago_public_key',
                'mercadopago_webhook_secret', 'itau_client_id', 'itau_client_secret', 'itau_chave_pix', 'itau_tipo_chave',
                'itau_certificado', 'itau_chave_privada', 'confirmacao',
                'sicredi_client_id', 'sicredi_client_secret', 'sicredi_chave_pix', 'sicredi_tipo_chave',
                'sicredi_ambiente', 'sicredi_url_homologacao', 'sicredi_certificado', 'sicredi_chave_privada',
            ]],
            'gerencial' => ['rotulo' => 'Gerencial', 'icone' => 'sliders-horizontal', 'campos' => [
                'evolution_base_url', 'evolution_api_key', 'evolution_instance',
                'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_from_address', 'smtp_from_name', 'impressao_modo', 'impressao_colunas',
                'impressao_agente_url', 'impressao_auto_imprimir', 'numero_inicial', 'numero_final', 'capacidade',
            ]],
        ];

        $errosPorAba = collect($abas)->map(fn ($aba) => collect($aba['campos'])->filter(fn ($campo) => $errors->has($campo))->count());
        $abaInicial = $errosPorAba->filter()->keys()->first()
            ?? collect([old('_aba'), request('aba')])->first(fn ($aba) => isset($abas[$aba]))
            ?? (request()->hasAny(['unidade_id', 'tipo']) ? 'gerencial' : 'geral');
    @endphp

    <div class="max-w-5xl" x-data="{ aba: @js($abaInicial) }">
    <nav class="mb-6 flex gap-1 overflow-x-auto rounded-2xl border border-gray-200 bg-white p-1.5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]" role="tablist">
        @foreach ($abas as $chave => $aba)
            <button type="button" role="tab" @click="aba = @js($chave)"
                    :aria-selected="aba === @js($chave)"
                    :class="aba === @js($chave)
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'text-slate-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-white/5'"
                    class="inline-flex min-w-[8rem] flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium transition">
                <x-dynamic-component :component="'lucide-'.$aba['icone']" class="h-4 w-4" />
                <span>{{ $aba['rotulo'] }}</span>
                @if ($errosPorAba[$chave] > 0)
                    <span class="rounded-full bg-rose-500 px-1.5 text-[11px] font-semibold leading-5 text-white">{{ $errosPorAba[$chave] }}</span>
                @endif
            </button>
        @endforeach
    </nav>

    <form id="empresa-form" method="POST" action="{{ route('empresa.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="_aba" :value="aba">

        <section x-show="aba === 'geral'" class="space-y-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
        <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
            <x-lucide-building-2 class="h-4 w-4 text-brand-500" /> Dados cadastrais
        </h2>

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700">Logo</label>
            <div class="flex items-center gap-4">
                <div class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-xl border border-dashed border-gray-300 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">
                    @if ($empresa->logoUrl())
                        <img src="{{ $empresa->logoUrl() }}" alt="Logo atual" class="h-full w-full object-contain">
                    @else
                        <span class="text-xs text-gray-400">Sem logo</span>
                    @endif
                </div>
                <div class="w-full max-w-md">
                    <x-file-input name="logo" accept=".jpg,.jpeg,.png,.webp" icon="image" help="JPG, PNG ou WEBP · até 2MB. Aparece nos contratos, vouchers de entrada e relatórios em PDF." />
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 [&_input]:min-h-11 [&_input]:border-gray-300 [&_input]:bg-transparent [&_input]:text-gray-800 [&_input]:outline-none [&_input]:transition [&_input]:focus:border-brand-500 [&_input]:focus:ring-3 [&_input]:focus:ring-brand-500/10 dark:[&_input]:border-gray-700 dark:[&_input]:text-white/90">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700">Nome</label>
                <input type="text" name="nome" id="empresa-nome" value="{{ old('nome', $empresa->nome) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Razão social</label>
                <input type="text" name="razao_social" id="empresa-razao-social" value="{{ old('razao_social', $empresa->razao_social) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div x-data="consultaCnpjForm({ url: @js(route('empresa.consultar-cnpj')), cnpj: @js(old('cnpj', $empresa->cnpj)) })">
                <label class="block text-sm font-medium text-slate-700">CNPJ</label>
                <div class="mt-1 flex gap-2">
                    <input type="text" name="cnpj" id="empresa-cnpj" x-model="cnpj" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="00.000.000/0001-00">
                    <button type="button" @click="consultar()" :disabled="consultando" class="shrink-0 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50 disabled:opacity-50 dark:border-gray-700 dark:hover:bg-white/5">
                        <span x-text="consultando ? 'Buscando…' : 'Consultar'"></span>
                    </button>
                </div>
                <p class="mt-1 text-xs" :class="erro ? 'text-rose-600' : 'text-slate-400'" x-text="erro || msg || 'Consulta automática preenche razão social, IE, endereço e IBGE.'"></p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">E-mail</label>
                <input type="email" name="email" id="empresa-email" value="{{ old('email', $empresa->email) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Telefone</label>
                <input type="text" name="telefone" id="empresa-telefone" value="{{ old('telefone', $empresa->telefone) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700">Endereço</label>
                <input type="text" name="endereco" id="empresa-endereco" value="{{ old('endereco', $empresa->configuracoes['endereco'] ?? '') }}" placeholder="Rua, número, bairro - cidade/UF" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-400">Aparece no cabeçalho dos contratos.</p>
            </div>
        </div>
        </section>

        @php $mp = $empresa->credenciaisMercadoPago(); $evo = $empresa->credenciaisEvolution(); @endphp

        <section x-show="aba === 'gerencial'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                <x-lucide-message-circle class="h-4 w-4 text-brand-500" /> Evolution API (WhatsApp)
            </h2>
            <p class="mt-1 text-xs text-slate-400">
                Usado pra régua de cobrança de mensalidade por WhatsApp. Se deixar em branco, o sistema usa a
                instância padrão da plataforma. Cadastre esta URL de webhook na instância:
                <code class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] dark:bg-gray-800">{{ route('webhooks.evolution') }}</code>
            </p>
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 [&_input]:min-h-11 [&_input]:border-gray-300 [&_input]:bg-transparent [&_input]:text-gray-800 [&_input]:outline-none [&_input]:transition [&_input]:focus:border-brand-500 [&_input]:focus:ring-3 [&_input]:focus:ring-brand-500/10 dark:[&_input]:border-gray-700 dark:[&_input]:text-white/90">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">URL base da instância</label>
                    <input type="url" name="evolution_base_url" value="{{ old('evolution_base_url', $evo['base_url']) }}" placeholder="https://sua-evolution-api.com" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('evolution_base_url')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">API Key</label>
                    <input type="password" name="evolution_api_key" value="{{ old('evolution_api_key') }}" autocomplete="off" placeholder="{{ $evo['api_key'] ? '••••••••••• (já configurado — deixe em branco pra manter)' : 'Chave da instância' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nome da instância</label>
                    <input type="text" name="evolution_instance" value="{{ old('evolution_instance', $evo['instance']) }}" placeholder="ex: parque-aquatico" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            {{-- Liga/desliga a régua automática de cobrança (o envio manual continua) --}}
            <label class="mt-5 flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
                <input type="checkbox" name="evolution_cobranca_automatica" value="1" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500"
                       @checked(old('evolution_cobranca_automatica', $empresa->cobrancaAutomaticaWhatsapp()))>
                <span>
                    <span class="font-medium text-gray-800 dark:text-white/90">Enviar cobranças automáticas de mensalidade por WhatsApp</span>
                    <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                        Lembrete {{ config('parque.cobranca_dias_antes_vencimento') }} dia(s) antes do vencimento e cobranças {{ implode(', ', config('parque.cobranca_dias_apos_vencimento')) }} dia(s) depois,
                        em fila de 1 mensagem a cada {{ config('parque.cobranca_intervalo_minutos') }} min ({{ config('parque.cobranca_janela_inicio') }}h às {{ config('parque.cobranca_janela_fim') }}h).
                        Desmarcado, nada é enviado sozinho — o botão "Cobrar por WhatsApp" da mensalidade continua funcionando.
                    </span>
                </span>
            </label>

            {{-- Teste da Evolution: conexão e, com um número, envio de texto + PDF --}}
            <div class="mt-5 rounded-xl border border-slate-200 p-4 dark:border-gray-700"
                 x-data="{
                    telefone: '', testando: false, erro: '', etapas: [],
                    async testar() {
                        this.testando = true; this.erro = ''; this.etapas = [];
                        try {
                            const r = await fetch(@js(route('empresa.whatsapp.testar')), {
                                method: 'POST',
                                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                body: JSON.stringify({ telefone: this.telefone }),
                            });
                            const d = await r.json().catch(() => ({}));
                            if (! r.ok) { this.erro = d.message || 'Não foi possível testar.'; return; }
                            this.etapas = d.etapas;
                        } catch (e) {
                            this.erro = 'Sem comunicação com o servidor.';
                        } finally { this.testando = false; }
                    },
                 }">
                <p class="text-sm font-semibold text-slate-700 dark:text-white/90">Testar WhatsApp</p>
                <p class="mt-0.5 text-xs text-slate-400">Usa a configuração <strong>salva</strong>. Sem número, só confere a conexão. Com um número, envia uma mensagem de texto e um PDF de teste.</p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <input type="tel" x-model="telefone" placeholder="(83) 99999-9999 (opcional)" @keydown.enter.prevent="testar()"
                           class="h-10 w-56 rounded-lg border border-slate-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white/90">
                    <button type="button" @click="testar()" :disabled="testando"
                            class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">
                        <x-lucide-plug-zap class="h-4 w-4" /> <span x-text="testando ? 'Testando...' : (telefone ? 'Testar e enviar' : 'Testar conexão')"></span>
                    </button>
                </div>
                <p x-show="erro" x-cloak x-text="erro" class="mt-3 text-xs font-semibold text-rose-600"></p>
                <ul x-show="etapas.length" x-cloak class="mt-3 space-y-1.5 text-sm">
                    <template x-for="e in etapas" :key="e.etapa">
                        <li class="flex items-start gap-2">
                            <span class="font-bold" :class="e.ok ? 'text-emerald-600' : 'text-rose-600'" x-text="e.ok ? '✓' : '✗'"></span>
                            <span><strong x-text="e.etapa + ':'"></strong> <span class="text-slate-600 dark:text-gray-300" x-text="e.texto"></span></span>
                        </li>
                    </template>
                </ul>
            </div>
        </section>

        @php $smtp = $empresa->configuracaoSmtp(); @endphp
        <section x-show="aba === 'gerencial'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                <x-lucide-mail class="h-4 w-4 text-brand-500" /> E-mail (SMTP)
            </h2>
            <p class="mt-1 text-xs text-slate-400">
                Conta de e-mail usada para enviar a carteirinha e o fechamento fiscal ao contador.
                Gmail: servidor <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">smtp.gmail.com</code>, porta 587 e uma
                <strong>senha de app</strong> (Conta Google → Segurança → Verificação em duas etapas → Senhas de app).
                Apague o servidor para deixar de usar este SMTP.
            </p>
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 [&_input]:min-h-11 [&_input]:border-gray-300 [&_input]:bg-transparent [&_input]:text-gray-800 [&_input]:outline-none [&_input]:transition [&_input]:focus:border-brand-500 [&_input]:focus:ring-3 [&_input]:focus:ring-brand-500/10 dark:[&_input]:border-gray-700 dark:[&_input]:text-white/90">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Servidor SMTP</label>
                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $smtp['host']) }}" placeholder="smtp.gmail.com" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('smtp_host')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Porta</label>
                    <input type="number" name="smtp_port" value="{{ old('smtp_port', $smtp['port']) }}" min="1" max="65535" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-400">587 (TLS) ou 465 (SSL).</p>
                    @error('smtp_port')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Usuário</label>
                    <input type="text" name="smtp_username" value="{{ old('smtp_username', $smtp['username']) }}" autocomplete="off" placeholder="seuemail@gmail.com" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('smtp_username')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Senha</label>
                    <input type="password" name="smtp_password" value="" autocomplete="new-password" placeholder="{{ $smtp['password'] !== '' ? '••••••••••• (já configurada — deixe em branco pra manter)' : 'Senha (ou senha de app)' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('smtp_password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">E-mail remetente</label>
                    <input type="email" name="smtp_from_address" value="{{ old('smtp_from_address', $smtp['from_address']) }}" placeholder="seuemail@gmail.com" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('smtp_from_address')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nome do remetente</label>
                    <input type="text" name="smtp_from_name" value="{{ old('smtp_from_name', $smtp['from_name']) }}" placeholder="{{ $empresa->nome }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            {{-- Teste do SMTP salvo --}}
            <div class="mt-5 rounded-xl border border-slate-200 p-4 dark:border-gray-700"
                 x-data="{
                    email: '', testando: false, ok: false, msg: '',
                    async testar() {
                        this.testando = true; this.msg = '';
                        try {
                            const r = await fetch(@js(route('empresa.email.testar')), {
                                method: 'POST',
                                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                body: JSON.stringify({ email: this.email }),
                            });
                            const d = await r.json().catch(() => ({}));
                            this.ok = r.ok;
                            this.msg = d.message || (r.ok ? 'Enviado.' : 'Não foi possível testar.');
                        } catch (e) {
                            this.ok = false; this.msg = 'Sem comunicação com o servidor.';
                        } finally { this.testando = false; }
                    },
                 }">
                <p class="text-sm font-semibold text-slate-700 dark:text-white/90">Testar e-mail</p>
                <p class="mt-0.5 text-xs text-slate-400">Usa a configuração <strong>salva</strong> e envia um e-mail de teste.</p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <input type="email" x-model="email" placeholder="para@exemplo.com" @keydown.enter.prevent="testar()"
                           class="h-10 w-56 rounded-lg border border-slate-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white/90">
                    <button type="button" @click="testar()" :disabled="testando || ! email"
                            class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">
                        <x-lucide-send class="h-4 w-4" /> <span x-text="testando ? 'Enviando...' : 'Enviar teste'"></span>
                    </button>
                </div>
                <p x-show="msg" x-cloak x-text="msg" class="mt-3 text-xs font-semibold" :class="ok ? 'text-emerald-600' : 'text-rose-600'"></p>
            </div>
        </section>

        @php $gw = $empresa->configuracaoGatewayPix(); @endphp

        <section x-show="aba === 'financeiro'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7" x-data="{ provedor: @js(old('gateway_pix_provedor', $gw['provedor'])) }">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                    <x-lucide-qr-code class="h-4 w-4 text-brand-500" /> Gateway de pagamento (cobrança Pix)
                </h2>
                @if ($empresa->gatewayPixAtivo())
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Ativo</span>
                @elseif ($gw['provedor'] !== \App\Models\Empresa::GATEWAY_PIX_NENHUM)
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700">Configuração incompleta</span>
                @endif
            </div>
            <p class="mt-1 text-xs text-slate-400">
                Escolha qual gateway gera o QR Code Pix. Com ele ativo, ao finalizar uma venda em <strong>Pix</strong> o
                PDV abre a tela de recebimento com o QR Code dinâmico e só registra a venda quando o pagamento for confirmado.
            </p>
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 [&_input]:min-h-11 [&_input]:border-gray-300 [&_input]:bg-transparent [&_input]:text-gray-800 [&_input]:outline-none [&_input]:transition [&_input]:focus:border-brand-500 [&_input]:focus:ring-3 [&_input]:focus:ring-brand-500/10 dark:[&_input]:border-gray-700 dark:[&_input]:text-white/90">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">Provedor</label>
                    <select name="gateway_pix_provedor" x-model="provedor" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Models\Empresa::provedoresGatewayPix() as $valor => $rotulo)
                            <option value="{{ $valor }}">{{ $rotulo }}</option>
                        @endforeach
                    </select>
                    @error('gateway_pix_provedor')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div x-show="provedor !== 'nenhum'" x-cloak>
                    <label class="block text-sm font-medium text-slate-700">Validade do QR Code (minutos)</label>
                    <input type="number" min="1" max="60" name="gateway_pix_expiracao_minutos" value="{{ old('gateway_pix_expiracao_minutos', $gw['expiracao_minutos']) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('gateway_pix_expiracao_minutos')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <template x-if="provedor === 'mercadopago'">
                    <div class="contents">
                        <p class="text-xs text-slate-400 sm:col-span-2">
                            Estas credenciais também geram o Pix da compra online e das mensalidades. Se o Access Token ficar em
                            branco, o sistema usa a conta padrão da plataforma. Cadastre esta URL de notificação no painel do
                            Mercado Pago (Suas integrações → Webhooks):
                            <code class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] dark:bg-gray-800">{{ route('webhooks.mercadopago') }}</code>
                        </p>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700">Access Token</label>
                            <input type="password" name="mercadopago_access_token" value="{{ old('mercadopago_access_token') }}" autocomplete="off" placeholder="{{ $mp['access_token'] ? '••••••••••• (já configurado — deixe em branco pra manter)' : 'APP_USR-...' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('mercadopago_access_token')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Public Key</label>
                            <input type="text" name="mercadopago_public_key" value="{{ old('mercadopago_public_key', $mp['public_key']) }}" autocomplete="off" placeholder="APP_USR-..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Webhook Secret</label>
                            <input type="password" name="mercadopago_webhook_secret" value="{{ old('mercadopago_webhook_secret') }}" autocomplete="off" placeholder="{{ $mp['webhook_secret'] ? '••••••••••• (já configurado — deixe em branco pra manter)' : 'Chave secreta do webhook' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-slate-400">Painel do Mercado Pago → Webhooks → "Assinatura secreta".</p>
                        </div>
                    </div>
                </template>

                <template x-if="provedor === 'itau'">
                    <div class="contents">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Client ID</label>
                            <input type="text" name="itau_client_id" value="{{ old('itau_client_id', $gw['itau']['client_id']) }}" autocomplete="off" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('itau_client_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Client Secret</label>
                            <input type="password" name="itau_client_secret" value="" autocomplete="new-password" placeholder="{{ $gw['itau']['client_secret'] !== '' ? '••••••••••• (já configurado — deixe em branco pra manter)' : 'Segredo da aplicação no Itaú' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('itau_client_secret')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Tipo da chave Pix</label>
                            <select name="itau_tipo_chave" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach (\App\Services\Integrations\Pix\ItauCertificadoService::TIPOS_CHAVE as $valor => $rotulo)
                                    <option value="{{ $valor }}" @selected(old('itau_tipo_chave', $gw['itau']['tipo_chave']) === $valor)>{{ $rotulo }}</option>
                                @endforeach
                            </select>
                            @error('itau_tipo_chave')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Chave Pix recebedora</label>
                            <input type="text" name="itau_chave_pix" value="{{ old('itau_chave_pix', $gw['itau']['chave_pix']) }}" placeholder="Mesma chave cadastrada no Bankline Itaú" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-slate-400">Precisa ser chave do Itaú desta conta (não de outro banco). CNPJ/CPF só números.</p>
                            @error('itau_chave_pix')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2 rounded-xl border {{ $gw['itau']['tem_certificado'] ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/70' }} p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold {{ $gw['itau']['tem_certificado'] ? 'text-emerald-800' : 'text-amber-800' }}">
                                        @if ($gw['itau']['tem_certificado'])
                                            Certificado mTLS ativo (salvo no banco e no arquivo)
                                        @else
                                            Certificado mTLS ainda não cadastrado
                                        @endif
                                    </p>
                                    @if ($gw['itau']['tem_certificado'])
                                        <p class="mt-1 text-xs text-emerald-700">
                                            @if ($gw['itau']['certificado_assunto'])
                                                Assunto: {{ $gw['itau']['certificado_assunto'] }} ·
                                            @endif
                                            @if ($gw['itau']['certificado_validade'])
                                                Válido até {{ $gw['itau']['certificado_validade']->format('d/m/Y') }}
                                                @if ($gw['itau']['certificado_validade']->isPast())
                                                    <span class="font-semibold text-rose-600">(expirado — renove no portal Itaú)</span>
                                                @elseif ($gw['itau']['certificado_validade']->lte(now()->addDays(30)))
                                                    <span class="font-semibold text-amber-700">(vence em breve)</span>
                                                @endif
                                            @else
                                                Validade não lida — envie o .crt de novo para registrar.
                                            @endif
                                        </p>
                                        <p class="mt-1 text-xs text-emerald-700/80">Os campos abaixo ficam vazios de propósito: o navegador nunca mostra arquivo já enviado. Não precisa reenviar ao salvar.</p>
                                    @else
                                        <p class="mt-1 text-xs text-amber-700">Use o certificado dinâmico do portal Itaú (CSR em sts.itau.com.br). A chave privada não pode ter senha.</p>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <x-file-input
                                    name="itau_certificado"
                                    :label="$gw['itau']['tem_certificado'] ? 'Substituir certificado (.crt)' : 'Certificado (.crt)'"
                                    accept=".crt,.pem,.cer"
                                    icon="file-check"
                                    :placeholder="$gw['itau']['tem_certificado'] ? 'Mantém o atual — escolha só para renovar' : 'Nenhum arquivo selecionado'"
                                />
                                <x-file-input
                                    name="itau_chave_privada"
                                    :label="$gw['itau']['tem_certificado'] ? 'Substituir chave privada (.key)' : 'Chave privada (.key)'"
                                    accept=".key,.pem"
                                    icon="file-check"
                                    :placeholder="$gw['itau']['tem_certificado'] ? 'Mantém a atual — escolha só para renovar' : 'Nenhum arquivo selecionado'"
                                />
                            </div>
                            @error('itau_certificado')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                            @error('itau_chave_privada')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </template>

                @php
                    $sc = $gw['sicredi'];
                    $sicrediCsr = app(\App\Services\Integrations\Pix\SicrediCertificadoService::class);
                    $sicrediEtapas = [
                        ['titulo' => 'Adesão na cooperativa', 'ok' => $sc['client_id'] !== '' || $sc['tem_certificado'] || $sc['csr_gerado_em'], 'texto' => 'Termo de adesão à API Pix + cadastro no Portal do Desenvolvedor.'],
                        ['titulo' => 'CSR gerado aqui', 'ok' => (bool) $sc['csr_gerado_em'] || $sc['tem_certificado'], 'texto' => 'Envie o .csr no Portal (Certificados e Credenciais).'],
                        ['titulo' => 'Certificado enviado', 'ok' => $sc['tem_certificado'], 'texto' => 'O certificado que o Sicredi assinar.'],
                        ['titulo' => 'Credenciais e chave Pix', 'ok' => $sc['client_id'] !== '' && $sc['client_secret'] !== '' && $sc['chave_pix'] !== '', 'texto' => 'Client ID/Secret gerados no Portal.'],
                    ];
                @endphp
                <template x-if="provedor === 'sicredi'">
                    <div class="contents" x-data="{ ambiente: @js(old('sicredi_ambiente', $sc['ambiente'])) }">
                        <div class="sm:col-span-2 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">Como ativar o Pix Sicredi</p>
                                    <p class="mt-0.5 text-xs text-emerald-800/80 dark:text-emerald-300/80">A liberação é feita pelo Sicredi (alguns dias). Siga as etapas; o PDF explica cada uma para levar à cooperativa.</p>
                                </div>
                                <a href="{{ route('empresa.pix.sicredi.passo-a-passo') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                    <x-lucide-file-down class="h-4 w-4" /> Passo a passo (PDF)
                                </a>
                            </div>
                            <ol class="mt-3 grid gap-2 sm:grid-cols-4">
                                @foreach ($sicrediEtapas as $i => $etapa)
                                    <li class="rounded-lg border bg-white p-2.5 text-xs dark:bg-white/[0.03] {{ $etapa['ok'] ? 'border-emerald-300 dark:border-emerald-500/40' : 'border-slate-200 dark:border-gray-700' }}">
                                        <span class="flex items-center gap-1.5 font-semibold {{ $etapa['ok'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-600 dark:text-gray-300' }}">
                                            <span class="grid h-5 w-5 place-items-center rounded-full text-[10px] {{ $etapa['ok'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ $etapa['ok'] ? '✓' : $i + 1 }}</span>
                                            {{ $etapa['titulo'] }}
                                        </span>
                                        <span class="mt-1 block text-slate-500 dark:text-gray-400">{{ $etapa['texto'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- CSR: a chave privada nasce e fica aqui; o cliente só leva o .csr ao Portal --}}
                        <div class="sm:col-span-2 rounded-xl border border-slate-200 p-4 dark:border-gray-700">
                            <p class="text-sm font-semibold text-slate-700 dark:text-white/90">CSR (pedido de certificado)</p>
                            <p class="mt-0.5 text-xs text-slate-500">O sistema gera a chave privada e o CSR no padrão exigido pelo Sicredi — não precisa de OpenSSL. Registre o .csr no Portal do Desenvolvedor em <em>Certificados e Credenciais → Registrar Novo CSR</em>.</p>
                            <div class="mt-3 flex flex-wrap items-end gap-3">
                                <div class="min-w-[220px] flex-1">
                                    <label class="block text-xs font-medium text-slate-600">Nome do parceiro (vai no certificado)</label>
                                    <div class="mt-1 flex items-center rounded-lg border border-slate-300 text-sm dark:border-gray-700">
                                        <span class="shrink-0 whitespace-nowrap pl-3 text-slate-400">api-parceiros-</span>
                                        <input type="text" form="sicredi-gerar-csr" name="nome_parceiro" value="{{ $sc['csr_nome_parceiro'] ?: $sicrediCsr->nomeParceiroPadrao($empresa) }}" maxlength="40" class="!min-h-9 w-full !border-0 bg-transparent px-1 py-2 !ring-0">
                                        <span class="shrink-0 whitespace-nowrap pr-3 text-slate-400">.sicredi.net</span>
                                    </div>
                                </div>
                                <button type="submit" form="sicredi-gerar-csr" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:border-gray-700 dark:hover:bg-white/5">
                                    {{ $sc['csr_gerado_em'] ? 'Gerar novo CSR' : 'Gerar CSR' }}
                                </button>
                                @if ($sicrediCsr->csrPendente($empresa))
                                    <a href="{{ route('empresa.pix.sicredi.csr.download') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-600">
                                        <x-lucide-download class="h-4 w-4" /> Baixar .csr
                                    </a>
                                @endif
                            </div>
                            @if ($sc['csr_gerado_em'] && $sicrediCsr->csrPendente($empresa))
                                <p class="mt-2 text-xs text-amber-700 dark:text-amber-300">CSR gerado em {{ $sc['csr_gerado_em']->format('d/m/Y H:i') }} — aguardando o certificado do Sicredi. Quando ele sair, envie abaixo (só o certificado: a chave já está guardada aqui).</p>
                            @endif
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Client ID</label>
                            <input type="text" name="sicredi_client_id" value="{{ old('sicredi_client_id', $sc['client_id']) }}" autocomplete="off" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('sicredi_client_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Client Secret</label>
                            <input type="password" name="sicredi_client_secret" value="" autocomplete="new-password" placeholder="{{ $sc['client_secret'] !== '' ? '••••••••••• (já configurado — deixe em branco pra manter)' : 'Gerado no Portal do Desenvolvedor' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('sicredi_client_secret')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Tipo da chave Pix</label>
                            <select name="sicredi_tipo_chave" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach (\App\Services\Integrations\Pix\CertificadoPixService::TIPOS_CHAVE as $valor => $rotulo)
                                    <option value="{{ $valor }}" @selected(old('sicredi_tipo_chave', $sc['tipo_chave']) === $valor)>{{ $rotulo }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Chave Pix recebedora</label>
                            <input type="text" name="sicredi_chave_pix" value="{{ old('sicredi_chave_pix', $sc['chave_pix']) }}" placeholder="Chave da conta Sicredi da empresa" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-slate-400">Precisa ser chave da conta Sicredi (não de outro banco). CNPJ/CPF só números.</p>
                            @error('sicredi_chave_pix')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Ambiente</label>
                            <select name="sicredi_ambiente" x-model="ambiente" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="producao">Produção (cobranças reais)</option>
                                <option value="homologacao">Homologação (testes)</option>
                            </select>
                        </div>
                        <div x-show="ambiente === 'homologacao'" x-cloak>
                            <label class="block text-sm font-medium text-slate-700">URL de homologação</label>
                            <input type="url" name="sicredi_url_homologacao" value="{{ old('sicredi_url_homologacao', $sc['url_homologacao']) }}" placeholder="https://... (informada pelo Sicredi)" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-slate-400">Não é pública: o Sicredi envia junto com as credenciais de teste.</p>
                            @error('sicredi_url_homologacao')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2 rounded-xl border {{ $sc['tem_certificado'] ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/70' }} p-4">
                            <p class="text-sm font-semibold {{ $sc['tem_certificado'] ? 'text-emerald-800' : 'text-amber-800' }}">
                                {{ $sc['tem_certificado'] ? 'Certificado mTLS ativo (salvo no banco e no arquivo)' : 'Certificado mTLS ainda não cadastrado' }}
                            </p>
                            @if ($sc['tem_certificado'])
                                <p class="mt-1 text-xs text-emerald-700">
                                    @if ($sc['certificado_assunto']) {{ $sc['certificado_assunto'] }} · @endif
                                    @if ($sc['certificado_validade'])
                                        Válido até {{ $sc['certificado_validade']->format('d/m/Y') }}
                                        @if ($sc['certificado_validade']->isPast())
                                            <span class="font-semibold text-rose-600">(expirado — gere novo CSR e renove no Portal)</span>
                                        @elseif ($sc['certificado_validade']->lte(now()->addDays(30)))
                                            <span class="font-semibold text-amber-700">(vence em breve — renove no Portal)</span>
                                        @endif
                                    @endif
                                </p>
                            @else
                                <p class="mt-1 text-xs text-amber-700">Envie o certificado que o Sicredi disponibilizar no Portal (.cer, .crt ou .pem — o .cer binário é convertido sozinho).</p>
                            @endif
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <x-file-input
                                    name="sicredi_certificado"
                                    :label="$sc['tem_certificado'] ? 'Substituir certificado' : 'Certificado assinado pelo Sicredi'"
                                    accept=".cer,.crt,.pem,.der"
                                    icon="file-check"
                                    :placeholder="$sc['tem_certificado'] ? 'Mantém o atual — escolha só para renovar' : 'Nenhum arquivo selecionado'"
                                />
                                <x-file-input
                                    name="sicredi_chave_privada"
                                    label="Chave privada (.key) — só se o CSR foi gerado fora do sistema"
                                    accept=".key,.pem"
                                    icon="key-round"
                                    placeholder="Opcional"
                                />
                            </div>
                            @error('sicredi_certificado')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                            @error('sicredi_chave_privada')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                            <button type="submit" form="sicredi-testar" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 disabled:opacity-50 dark:bg-transparent" @disabled(! ($sc['client_id'] !== '' && $sc['client_secret'] !== '' && $sc['tem_certificado']))>
                                <x-lucide-plug-zap class="h-4 w-4" /> Testar conexão com o Sicredi
                            </button>
                            <span class="text-xs text-slate-400">Salve as credenciais e o certificado antes de testar. O teste só autentica — não cria cobrança.</span>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        @php $imp = $empresa->configuracaoImpressao(); @endphp

        <section x-show="aba === 'fiscal'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                <x-lucide-landmark class="h-4 w-4 text-brand-500" /> Dados do emitente
            </h2>
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3 [&_input]:min-h-11 [&_input]:border-gray-300 [&_input]:bg-transparent [&_input]:text-gray-800 [&_input]:outline-none [&_input]:transition [&_input]:focus:border-brand-500 [&_input]:focus:ring-3 [&_input]:focus:ring-brand-500/10 dark:[&_input]:border-gray-700 dark:[&_input]:text-white/90">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Inscrição estadual (IE)</label>
                    <input type="text" name="ie" id="empresa-ie" value="{{ old('ie', $empresa->ie) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Inscrição municipal (IM)</label>
                    <input type="text" name="im" value="{{ old('im', $empresa->im) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">CNAE</label>
                    <input type="text" name="cnae" id="empresa-cnae" value="{{ old('cnae', $empresa->cnae) }}" maxlength="7" inputmode="numeric" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('cnae')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">Regime tributário</label>
                    <select name="regime_tributario" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Models\Empresa::regimesTributarios() as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected(old('regime_tributario', $empresa->regime_tributario ?? 'simples') === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Autorizador XML (CNPJ)</label>
                    <input type="text" name="aut_xml" value="{{ old('aut_xml', $empresa->aut_xml) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Opcional">
                </div>
            </div>
        </section>

        <section x-show="aba === 'fiscal'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                <x-lucide-file-text class="h-4 w-4 text-brand-500" /> NF-e / NFC-e / NFS-e
            </h2>
            <p class="mt-1 text-xs text-slate-400">
                Na NFS-e, o bloco <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">&lt;serv&gt;</code> usa:
                <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">cLocPrestacao</code>,
                <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">cTribNac</code>,
                <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">cTribMun</code> e
                <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">xDescServ</code> (descrição da diária/consumo).
                Tokens em branco mantêm o valor salvo.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3 [&_input]:min-h-11 [&_input]:border-gray-300 [&_input]:bg-transparent [&_input]:text-gray-800 [&_input]:outline-none [&_input]:transition [&_input]:focus:border-brand-500 [&_input]:focus:ring-3 [&_input]:focus:ring-brand-500/10 dark:[&_input]:border-gray-700 dark:[&_input]:text-white/90 [&_select]:min-h-11 [&_select]:border-gray-300 [&_select]:bg-transparent">
            <div
                class="relative"
                x-data="buscaCidadeIbge({
                    url: @js(route('cidades.autocomplete')),
                    codigo: @js(old('codigo_municipio_ibge', $empresa->codigo_municipio_ibge)),
                })"
            >
                <label class="block text-sm font-medium text-slate-700">cLocPrestacao — município IBGE</label>
                <input
                    type="text"
                    name="codigo_municipio_ibge"
                    id="empresa-ibge"
                    x-model="codigo"
                    @input.debounce.300ms="buscar()"
                    @focus="buscar()"
                    maxlength="80"
                    autocomplete="off"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    placeholder="2704302 ou nome da cidade"
                >
                <p class="mt-1 text-xs text-slate-400">
                    XML: <code class="rounded bg-slate-100 px-1 dark:bg-gray-800">&lt;cLocPrestacao&gt;</code> e <code class="rounded bg-slate-100 px-1 dark:bg-gray-800">&lt;cLocEmi&gt;</code>.
                    <a href="{{ route('cidades.index') }}" class="text-brand-600 hover:underline">Gerenciar cidades</a>
                </p>
                <ul
                    x-cloak
                    x-show="aberta && itens.length"
                    class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"
                >
                    <template x-for="item in itens" :key="item.codigo">
                        <li>
                            <button
                                type="button"
                                class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50 dark:hover:bg-white/5"
                                @click="selecionar(item)"
                                x-text="item.text"
                            ></button>
                        </li>
                    </template>
                </ul>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">cTribNac — CTN / LC 116 (hospedagem)</label>
                <input type="text" name="codigo_servico_hospedagem_lc116" value="{{ old('codigo_servico_hospedagem_lc116', $empresa->codigo_servico_hospedagem_lc116 ?: '09.01.05') }}" maxlength="10" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="09.01.05">
                <p class="mt-1 text-xs text-slate-400">Ex.: 09.01.05 → XML <code class="rounded bg-slate-100 px-1 dark:bg-gray-800">&lt;cTribNac&gt;090105&lt;/cTribNac&gt;</code>. Pousadas/pensões; hotéis: 09.01.01.</p>
                @error('codigo_servico_hospedagem_lc116')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">cTribMun — trib. municipal (hospedagem)</label>
                <input type="text" name="codigo_tributacao_municipal_hospedagem" value="{{ old('codigo_tributacao_municipal_hospedagem', $empresa->codigo_tributacao_municipal_hospedagem) }}" maxlength="20" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Ex.: 010">
                <p class="mt-1 text-xs text-slate-400">XML: <code class="rounded bg-slate-100 px-1 dark:bg-gray-800">&lt;cTribMun&gt;</code> (código da lista municipal, ex. 010).</p>
                @error('codigo_tributacao_municipal_hospedagem')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Alíquota ISS hospedagem (%)</label>
                <input type="number" name="aliquota_iss_hospedagem" value="{{ old('aliquota_iss_hospedagem', $empresa->aliquota_iss_hospedagem) }}" min="0" max="5" step="0.01" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Ex.: 2,00">
                <p class="mt-1 text-xs text-slate-400">XML: <code class="rounded bg-slate-100 px-1 dark:bg-gray-800">&lt;pAliq&gt;</code>. Deixe vazio se o município calcular.</p>
                @error('aliquota_iss_hospedagem')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-3 rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-3 py-2 text-xs text-slate-500 dark:border-gray-700 dark:bg-gray-900/40 dark:text-slate-400">
                <strong class="font-medium text-slate-600 dark:text-slate-300">xDescServ</strong> —
                não tem campo próprio: na diária usa o texto gerado da hospedagem
                (<em>“Hospedagem quarto X — N diária(s)”</em>; em consumo/serviço usa o
                <strong>nome do produto</strong> (cadastro de Produtos).
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Ambiente SEFAZ</label>
                    <select name="ambiente_nfe" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="2" @selected((int) old('ambiente_nfe', $empresa->ambiente_nfe ?? 2) === 2)>Homologação</option>
                        <option value="1" @selected((int) old('ambiente_nfe', $empresa->ambiente_nfe ?? 2) === 1)>Produção</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">CSC (NFC-e)</label>
                    <input type="password" name="csc" value="{{ old('csc') }}" autocomplete="off" placeholder="{{ $empresa->csc ? '•••••••• (já configurado)' : 'Código CSC' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">CSC ID / idToken</label>
                    <input type="text" name="csc_id" value="{{ old('csc_id', $empresa->csc_id) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Série NF-e</label>
                    <input type="number" min="1" name="numero_serie_nfe" value="{{ old('numero_serie_nfe', $empresa->numero_serie_nfe ?? 1) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Últ. NF-e produção</label>
                    <input type="number" min="0" name="numero_ultima_nfe_producao" value="{{ old('numero_ultima_nfe_producao', $empresa->numero_ultima_nfe_producao ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Últ. NF-e homologação</label>
                    <input type="number" min="0" name="numero_ultima_nfe_homologacao" value="{{ old('numero_ultima_nfe_homologacao', $empresa->numero_ultima_nfe_homologacao ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Série NFC-e (padrão)</label>
                    <input type="number" min="1" name="numero_serie_nfce" value="{{ old('numero_serie_nfce', $empresa->numero_serie_nfce ?? 1) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('numero_serie_nfce')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-slate-500">Usada pelos terminais sem série própria. Série por caixa em <a href="{{ route('terminais.index') }}" class="underline">Terminais</a>.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Últ. NFC-e produção</label>
                    <input type="number" min="0" name="numero_ultima_nfce_producao" value="{{ old('numero_ultima_nfce_producao', $empresa->numero_ultima_nfce_producao ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Últ. NFC-e homologação</label>
                    <input type="number" min="0" name="numero_ultima_nfce_homologacao" value="{{ old('numero_ultima_nfce_homologacao', $empresa->numero_ultima_nfce_homologacao ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Provedor NFS-e</label>
                    <select name="nfse_provider" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="nacional_gov" @selected(old('nfse_provider', $empresa->nfse_provider ?? 'nacional_gov') === 'nacional_gov')>NFS-e Nacional (Gov.br)</option>
                        <option value="municipio" @selected(old('nfse_provider', $empresa->nfse_provider ?? '') === 'municipio')>Municipal (prefeitura / ACBr)</option>
                        <option value="integranotas" @selected(old('nfse_provider', $empresa->nfse_provider ?? '') === 'integranotas')>Integra Notas / CloudDFe</option>
                    </select>
                    <p class="mt-1 text-xs text-slate-400">Com Nacional desmarcada, a emissão usa o provedor do IBGE (ex.: Maceió → GISS).</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Série NFS-e / DPS</label>
                    <input type="number" min="1" name="numero_serie_nfse" value="{{ old('numero_serie_nfse', $empresa->numero_serie_nfse ?? 1) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Últ. NFS-e / DPS</label>
                    <input type="number" min="0" name="numero_ultima_nfse" value="{{ old('numero_ultima_nfse', $empresa->numero_ultima_nfse ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-3">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
                        <input type="checkbox" name="nfse_nacional_habilitado" value="1" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-600" @checked(old('nfse_nacional_habilitado', $empresa->nfse_nacional_habilitado))>
                        <span>
                            <span class="font-medium text-slate-700">Habilitar emissão NFS-e Nacional</span>
                            <span class="mt-0.5 block text-xs text-slate-400">
                                Só funciona se o município estiver no Padrão Nacional (SEFIN).
                                Maceió e demais GISS: deixe desmarcado — o sistema emite na prefeitura
                                pelo IBGE mesmo com a opção marcada (evita erro E0039).
                            </span>
                        </span>
                    </label>
                </div>

                <div class="sm:col-span-3" x-data="{ auth: '{{ old('nfse_auth_mode', $empresa->nfse_auth_mode ?? 'certificado') }}' }">
                    <label class="block text-sm font-medium text-slate-700">Autenticação NFS-e municipal</label>
                    <p class="mt-1 text-xs text-slate-400">
                        GISS (Maceió) usa certificado digital A1 para assinar o XML e no mTLS.
                        Alguns provedores também pedem usuário/senha do portal — escolha abaixo.
                    </p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:gap-6">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="radio" name="nfse_auth_mode" value="certificado" x-model="auth" class="h-4 w-4 border-gray-300 text-brand-600" @checked(old('nfse_auth_mode', $empresa->nfse_auth_mode ?? 'certificado') === 'certificado')>
                            Via certificado digital A1
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="radio" name="nfse_auth_mode" value="usuario_senha" x-model="auth" class="h-4 w-4 border-gray-300 text-brand-600" @checked(old('nfse_auth_mode', $empresa->nfse_auth_mode ?? '') === 'usuario_senha')>
                            Via usuário e senha do portal
                        </label>
                    </div>
                    @error('nfse_auth_mode')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror

                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3" x-show="auth === 'usuario_senha'" x-cloak>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Usuário do portal</label>
                            <input type="text" name="nfse_ws_user" value="{{ old('nfse_ws_user', $empresa->nfse_ws_user) }}" maxlength="120" autocomplete="off" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Login do webservice / portal">
                            @error('nfse_ws_user')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Senha do portal</label>
                            <input type="password" name="nfse_ws_senha" value="{{ old('nfse_ws_senha') }}" autocomplete="off" placeholder="{{ $empresa->nfse_ws_senha ? '•••••••• (já configurada)' : 'Senha do portal' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('nfse_ws_senha')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Chave de acesso</label>
                            <input type="text" name="nfse_ws_chave_acesso" value="{{ old('nfse_ws_chave_acesso', $empresa->nfse_ws_chave_acesso) }}" maxlength="255" autocomplete="off" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Opcional">
                        </div>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">Token NFS-e (Integra Notas)</label>
                    <input type="password" name="token_nfse" value="{{ old('token_nfse') }}" autocomplete="off" placeholder="{{ $empresa->token_nfse ? '•••••••• (já configurado)' : 'Vazio = TOKEN_NFSE do .env' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Token IBPT</label>
                    <input type="password" name="token_ibpt" value="{{ old('token_ibpt') }}" autocomplete="off" placeholder="{{ $empresa->token_ibpt ? '••••••••' : 'Vazio = TOKEN_IBPT do .env' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-medium text-slate-700">Token Bluesoft Cosmos (EAN)</label>
                    <input type="password" name="bluesoft_token" value="{{ old('bluesoft_token') }}" autocomplete="off" placeholder="{{ $empresa->bluesoft_token ? '•••••••• (já configurado na empresa)' : 'Vazio = COSMOS_TOKEN do .env' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-400">Prioridade: token da empresa → <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">COSMOS_TOKEN</code> da plataforma.</p>
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-sm font-medium text-slate-700">Observação padrão NF-e</label>
                    <input type="text" name="observacao_padrao_nfe" value="{{ old('observacao_padrao_nfe', $empresa->observacao_padrao_nfe) }}" maxlength="500" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-sm font-medium text-slate-700">Observação padrão NFC-e</label>
                    <input type="text" name="observacao_padrao_nfce" value="{{ old('observacao_padrao_nfce', $empresa->observacao_padrao_nfce) }}" maxlength="500" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <section x-show="aba === 'fiscal'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                <x-lucide-shield-check class="h-4 w-4 text-brand-500" /> Certificado digital A1
            </h2>
            <p class="mt-1 text-xs text-slate-400">
                Arquivo <strong>.pfx / .p12 / .bin</strong> armazenado no banco e no storage privado persistente. Senha gravada criptografada.
                @if ($empresa->temCertificadoDigital())
                    <span class="text-emerald-600">Certificado já cadastrado{{ $empresa->certificado_validade ? ' · validade '.$empresa->certificado_validade->format('d/m/Y') : '' }}.</span>
                    <a href="{{ route('empresa.certificado.download') }}" class="ml-2 text-sky-600 hover:underline">Baixar .pfx</a>
                    <button type="submit" form="empresa-remover-certificado" class="ml-2 text-rose-600 hover:underline">Remover certificado</button>
                @else
                    <span class="text-amber-600">Nenhum certificado enviado ainda.</span>
                @endif
            </p>
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-file-input name="certificado" label="Arquivo do certificado" accept=".pfx,.p12,.bin,application/x-pkcs12" icon="shield-check" />
                <div>
                    <label class="block text-sm font-medium text-slate-700">Senha do certificado</label>
                    <input type="password" name="certificado_senha" value="{{ old('certificado_senha') }}" autocomplete="new-password" placeholder="{{ $empresa->temCertificadoDigital() ? '•••••••• (deixe em branco pra manter)' : 'Senha do .pfx' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('certificado_senha')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section x-show="aba === 'gerencial'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                <x-lucide-printer class="h-4 w-4 text-brand-500" /> Impressão do cupom (PDV)
            </h2>
            <p class="mt-1 text-xs text-slate-400">
                Define como o comprovante de venda é impresso após finalizar no PDV.
                <strong>DOM 80mm</strong> usa a impressora do navegador; <strong>ESC/POS</strong> envia bytes
                direto pra impressora térmica (agente local ou Web Serial).
            </p>

            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 [&_input]:min-h-11 [&_input]:border-gray-300 [&_input]:bg-white [&_input]:text-gray-900 [&_input]:outline-none [&_input]:transition [&_input]:focus:border-brand-500 [&_input]:focus:ring-3 [&_input]:focus:ring-brand-500/10 dark:[&_input]:border-gray-700 dark:[&_input]:bg-gray-900 dark:[&_input]:text-white">
                <div class="sm:col-span-2">
                    <label class="form-label">Modo de impressão</label>
                    <select name="impressao_modo" class="form-control mt-1">
                        <option value="dom" @selected(old('impressao_modo', $imp['modo']) === 'dom')>Somente DOM 80mm (navegador)</option>
                        <option value="escpos" @selected(old('impressao_modo', $imp['modo']) === 'escpos')>Somente ESC/POS (térmica)</option>
                        <option value="ambos" @selected(old('impressao_modo', $imp['modo']) === 'ambos')>Ambos (padrão destacado conforme escolha)</option>
                    </select>
                    @error('impressao_modo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">Colunas ESC/POS</label>
                    <select name="impressao_colunas" class="form-control mt-1">
                        <option value="48" @selected((int) old('impressao_colunas', $imp['colunas']) === 48)>48 — bobina 80mm</option>
                        <option value="42" @selected((int) old('impressao_colunas', $imp['colunas']) === 42)>42 — bobina ~72mm</option>
                        <option value="40" @selected((int) old('impressao_colunas', $imp['colunas']) === 40)>40 — bobina ~72mm</option>
                        <option value="32" @selected((int) old('impressao_colunas', $imp['colunas']) === 32)>32 — bobina 58mm</option>
                    </select>
                    @error('impressao_colunas')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div x-data="{
                        testando: false, resultado: null,
                        async testar() {
                            this.testando = true; this.resultado = null;
                            const url = (this.$refs.agenteUrl.value || 'http://127.0.0.1:9110').replace(/\/$/, '');
                            try {
                                const r = await fetch(url + '/status', { signal: AbortSignal.timeout(3000) });
                                const d = await r.json();
                                this.resultado = r.ok && d.ok
                                    ? { ok: true, texto: 'Agente funcionando — impressora: ' + (d.impressora || 'não escolhida') }
                                    : { ok: false, texto: d.erro || 'O agente respondeu com erro.' };
                            } catch (e) {
                                this.resultado = { ok: false, texto: 'Agente não encontrado neste computador. Baixe e rode o INSTALAR.bat.' };
                            } finally { this.testando = false; }
                        },
                    }">
                    <label class="form-label">URL do agente ESC/POS</label>
                    <input type="url" name="impressao_agente_url" x-ref="agenteUrl" value="{{ old('impressao_agente_url', $imp['agente_url']) }}" placeholder="http://127.0.0.1:9110" class="form-control mt-1">
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a href="{{ route('empresa.agente-impressao') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600">
                            <x-lucide-download class="h-3.5 w-3.5" /> Baixar agente (Windows)
                        </a>
                        <button type="button" @click="testar()" :disabled="testando" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">
                            <x-lucide-plug-zap class="h-3.5 w-3.5" /> <span x-text="testando ? 'Testando...' : 'Testar agente'"></span>
                        </button>
                    </div>
                    <p x-show="resultado" x-cloak class="mt-2 text-xs font-medium" :class="resultado?.ok ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600'" x-text="resultado?.texto"></p>
                    <p class="mt-1 text-xs text-slate-400">Programa leve que imprime direto na térmica, com texto preto e nítido. Instale no computador de cada caixa (extraia o ZIP e rode o INSTALAR.bat). Deixe o padrão se usar Web Serial ou download .bin.</p>
                    @error('impressao_agente_url')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
                        <input type="checkbox" name="impressao_auto_imprimir" value="1" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500" @checked(old('impressao_auto_imprimir', $imp['auto_imprimir']))>
                        <span>
                            <span class="font-medium text-slate-700 dark:text-white/90">Imprimir automaticamente ao abrir o comprovante</span>
                            <span class="mt-0.5 block text-xs text-slate-400">Dispara o modo escolhido assim que a tela do cupom carrega (útil no fluxo do PDV).</span>
                        </span>
                    </label>
                </div>
            </div>
        </section>

        <div class="sticky bottom-0 z-10 -mx-1 flex items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white/95 px-5 py-3 shadow-theme-xs backdrop-blur dark:border-gray-800 dark:bg-gray-900/95">
            <p class="text-xs text-slate-400">O botão salva todas as abas de uma vez.</p>
            <button class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600">
                <x-lucide-save class="h-4 w-4" /> Salvar alterações
            </button>
        </div>
    </form>

    <section x-show="aba === 'financeiro'" x-cloak class="mt-6 space-y-4 rounded-2xl border border-rose-200 bg-rose-50/60 p-5 shadow-sm dark:border-rose-900/50 dark:bg-rose-950/30 sm:p-7">
        <div>
            <h2 class="flex items-center gap-2 text-sm font-semibold text-rose-800 dark:text-rose-300">
                <x-lucide-trash-2 class="h-4 w-4" /> Manutenção financeira
            </h2>
            <p class="mt-1 text-xs text-rose-700/80 dark:text-rose-300/70">
                Remove contas a pagar e a receber avulsas desta empresa. Não apaga mensalidades, vendas, PDV nem histórico de caixa já fechado.
                Contas baixadas são estornadas automaticamente quando o caixa ainda estiver aberto.
            </p>
        </div>
        <form
            method="POST"
            action="{{ route('empresa.limpar-financeiro') }}"
            class="flex flex-wrap items-end gap-3"
            onsubmit="return confirm('Isso remove todas as contas a pagar/receber avulsas. Continuar?')"
        >
            @csrf
            <div>
                <label class="block text-xs font-medium text-rose-800 dark:text-rose-300">Digite LIMPAR para confirmar</label>
                <input
                    type="text"
                    name="confirmacao"
                    required
                    autocomplete="off"
                    placeholder="LIMPAR"
                    class="mt-1 w-40 rounded-lg border border-rose-300 bg-white px-3 py-2 text-sm dark:border-rose-800 dark:bg-gray-900"
                >
                @error('confirmacao')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="h-11 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700">
                Limpar financeiro
            </button>
            <a href="{{ route('financeiro.index') }}" class="h-11 inline-flex items-center text-sm font-medium text-rose-800 underline-offset-2 hover:underline dark:text-rose-300">
                Ir para Financeiro →
            </a>
        </form>
    </section>

    {{-- Ações do Pix Sicredi (botões ficam na aba Financeiro, ligados por form="...") --}}
    <form id="sicredi-gerar-csr" method="POST" action="{{ route('empresa.pix.sicredi.csr') }}" class="hidden"
        onsubmit="return {{ $empresa->configuracaoGatewayPix()['sicredi']['csr_gerado_em'] ? "confirm('Gerar um NOVO CSR? O anterior deixa de valer: o certificado precisará ser emitido a partir do novo.')" : 'true' }}">
        @csrf
    </form>
    <form id="sicredi-testar" method="POST" action="{{ route('empresa.pix.sicredi.testar') }}" class="hidden">
        @csrf
    </form>

    @if ($empresa->temCertificadoDigital())
        <form id="empresa-remover-certificado" method="POST" action="{{ route('empresa.certificado.destroy') }}" class="hidden" onsubmit="return confirm('Remover o certificado digital e a senha cadastrada?')">
            @csrf
            @method('DELETE')
        </form>
    @endif

    @can('create', App\Models\PontoAtendimento::class)
    @if($unidades->isNotEmpty())
    <section x-show="aba === 'gerencial'" x-cloak class="mt-6 space-y-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-7">
        <div>
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-white/90">
                <x-lucide-utensils class="h-4 w-4 text-brand-500" /> Mesas e comandas (Food)
            </h2>
            <p class="mt-1 text-xs text-slate-400">Cadastro em faixa por unidade. O mapa operacional fica em Mesas e Comandas.</p>
        </div>

        <form method="GET" action="{{ route('empresa.edit') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="aba" value="gerencial">
            <label class="text-sm font-medium text-slate-700 dark:text-white/80">Unidade
                <select name="unidade_id" class="form-control mt-1" onchange="this.form.submit()">
                    @foreach($unidades as $unidade)
                        <option value="{{ $unidade->id }}" @selected($unidade->id === $unidadeFoodId)>{{ $unidade->nome }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-slate-700 dark:text-white/80">Tipo
                <select name="tipo" class="form-control mt-1" onchange="this.form.submit()">
                    <option value="mesa" @selected($tipoFood === 'mesa')>Mesas</option>
                    <option value="comanda" @selected($tipoFood === 'comanda')>Comandas</option>
                </select>
            </label>
        </form>

        <div>
            <h3 class="text-sm font-semibold text-slate-700 dark:text-white/90">
                Cadastrar {{ $tipoFood === 'mesa' ? 'mesas' : 'comandas' }} em faixa
            </h3>
            <p class="mt-1 text-xs text-slate-400">
                Números únicos por tipo nesta unidade. Ex.: 1 a 20 cria as {{ $tipoFood }}s 1…20.
            </p>
            <form method="POST" action="{{ route('food.pontos.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <input type="hidden" name="unidade_id" value="{{ $unidadeFoodId }}">
                <input type="hidden" name="tipo" value="{{ $tipoFood }}">

                <label class="text-sm font-medium text-slate-700 dark:text-white/80">
                    {{ $tipoFood === 'mesa' ? 'Mesa inicial' : 'Comanda inicial' }}
                    <input type="number" name="numero_inicial" min="1" max="9999" required value="{{ old('numero_inicial') }}"
                           class="form-control mt-1 @error('numero_inicial') border-rose-500 @enderror">
                    @error('numero_inicial')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </label>

                <label class="text-sm font-medium text-slate-700 dark:text-white/80">
                    {{ $tipoFood === 'mesa' ? 'Mesa final' : 'Comanda final' }}
                    <input type="number" name="numero_final" min="1" max="9999" required value="{{ old('numero_final') }}"
                           class="form-control mt-1 @error('numero_final') border-rose-500 @enderror">
                    @error('numero_final')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </label>

                <label class="text-sm font-medium text-slate-700 dark:text-white/80">
                    Capacidade (opcional)
                    <input type="number" name="capacidade" min="1" max="999" value="{{ old('capacidade') }}"
                           class="form-control mt-1 @error('capacidade') border-rose-500 @enderror" placeholder="Ex.: 4">
                    @error('capacidade')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </label>

                <div class="flex items-end">
                    <button type="submit" class="h-11 w-full rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">
                        Gerar faixa
                    </button>
                </div>
            </form>
        </div>

        <div>
            <h3 class="text-sm font-semibold text-slate-700 dark:text-white/90">
                {{ $tipoFood === 'mesa' ? 'Mesas' : 'Comandas' }} cadastradas
                <span class="font-normal text-slate-400">({{ $pontosFood->count() }})</span>
            </h3>
            @if($pontosFood->isEmpty())
                <p class="mt-2 text-sm text-slate-500">Nenhuma {{ $tipoFood }} nesta unidade.</p>
            @else
                <ul class="mt-3 max-h-56 divide-y overflow-y-auto rounded-xl border border-gray-200 dark:divide-gray-800 dark:border-gray-800">
                    @foreach($pontosFood as $ponto)
                        <li class="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                            <span class="font-medium">{{ $ponto->identificacao }}</span>
                            <span class="capitalize text-slate-500">{{ $ponto->status }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('food.index', ['unidade_id' => $unidadeFoodId, 'tipo' => $tipoFood]) }}" class="mt-3 inline-block text-sm font-semibold text-sky-600 hover:underline">
                    Abrir mapa operacional →
                </a>
            @endif
        </div>
    </section>
    @endif
    @endcan
    </div>
@endsection

@push('scripts')
<script>
function consultaCnpjForm(cfg) {
    return {
        url: cfg.url,
        cnpj: cfg.cnpj || '',
        consultando: false,
        erro: '',
        msg: '',
        async consultar() {
            this.erro = '';
            this.msg = '';
            const digitos = String(this.cnpj || '').replace(/\D+/g, '');
            if (digitos.length !== 14) {
                this.erro = 'Informe um CNPJ com 14 dígitos.';
                return;
            }
            this.consultando = true;
            try {
                const res = await fetch(`${this.url}?cnpj=${encodeURIComponent(digitos)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (!res.ok) {
                    this.erro = data.message || 'Não foi possível consultar o CNPJ.';
                    return;
                }
                const set = (id, val) => {
                    const el = document.getElementById(id);
                    if (el && val) {
                        el.value = val;
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                };
                if (data.cnpj) this.cnpj = data.cnpj;
                set('empresa-nome', data.nome);
                set('empresa-razao-social', data.razao_social);
                set('empresa-ie', data.ie);
                set('empresa-email', data.email);
                set('empresa-telefone', data.telefone);
                set('empresa-endereco', data.endereco);
                set('empresa-ibge', data.codigo_municipio_ibge);
                set('empresa-cnae', data.cnae);
                this.msg = 'Dados preenchidos' + (data.fonte ? ` (${data.fonte})` : '') + '. Revise antes de salvar.';
            } catch (e) {
                this.erro = 'Falha de rede ao consultar o CNPJ.';
            } finally {
                this.consultando = false;
            }
        },
    };
}

function buscaCidadeIbge(cfg) {
    return {
        url: cfg.url,
        codigo: cfg.codigo || '',
        itens: [],
        aberta: false,
        async buscar() {
            const busca = String(this.codigo || '').trim();
            if (busca.length < 2) {
                this.itens = [];
                this.aberta = false;
                return;
            }
            try {
                const res = await fetch(`${this.url}?busca=${encodeURIComponent(busca)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                this.itens = res.ok ? await res.json() : [];
                this.aberta = this.itens.length > 0;
            } catch (e) {
                this.itens = [];
                this.aberta = false;
            }
        },
        selecionar(item) {
            this.codigo = item.codigo;
            this.itens = [];
            this.aberta = false;
        },
    };
}
</script>
@endpush
