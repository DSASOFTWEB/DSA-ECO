<!DOCTYPE html>
<html lang="pt-BR" class="h-full" x-data="{ darkMode: localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && matchMedia('(prefers-color-scheme: dark)').matches) }" :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Criar conta · {{ config('app.name') }}</title>
    <script>if(localStorage.getItem('theme')==='dark'||(!localStorage.getItem('theme')&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-white text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
    <main class="relative grid min-h-screen lg:grid-cols-2">
        <button type="button" class="icon-button absolute right-5 top-5 z-20 border border-gray-200 bg-white shadow-theme-sm dark:border-gray-700 dark:bg-gray-900" @click="darkMode=!darkMode; localStorage.setItem('theme',darkMode?'dark':'light')" aria-label="Alternar tema">
            <svg x-show="!darkMode" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="1.8" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.4 6.4L17 17M7 7 5.6 5.6m12.8 0L17 7M7 17l-1.4 1.4M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"/></svg>
            <svg x-cloak x-show="darkMode" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="1.8" d="M20 15.5A9 9 0 0 1 8.5 4 9 9 0 1 0 20 15.5Z"/></svg>
        </button>

        <section class="flex items-center justify-center px-5 py-16 sm:px-10 lg:px-16">
            <div class="w-full max-w-lg">
                <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-2.5 lg:hidden">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sky-600 text-white shadow-theme-sm">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="1.8" d="M3 16.5c2.5-2 4.5-2 7 0s4.5 2 7 0 3.5-2 4-1.5M4 12c2-1.5 4-1.5 6 0s4 1.5 6 0 3.5-1.5 4-1M6 7.5h12"/></svg>
                    </span>
                </a>

                <div class="mb-8">
                    <p class="mb-2 text-sm font-medium text-sky-600 dark:text-sky-400">SaaS para parques aquáticos</p>
                    <h1 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Crie a conta do seu parque</h1>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ $diasTeste }} dias grátis, sem cartão de crédito. Leva menos de 2 minutos.</p>
                </div>

                @include('partials.flash')

                <form method="POST" action="{{ route('cadastro.store') }}" class="space-y-5" x-data="consultaCnpjCadastro(@js(route('cadastro.consultar-cnpj')))">
                    @csrf

                    <div>
                        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Plano (após o teste grátis)</h2>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($planos as $chave => $p)
                                <label class="cursor-pointer">
                                    <input type="radio" name="plano" value="{{ $chave }}" class="peer sr-only" @checked(old('plano', $planoEscolhido) === $chave)>
                                    <span class="block rounded-xl border border-gray-300 p-3 text-center transition hover:border-sky-400 peer-checked:border-sky-600 peer-checked:bg-sky-50 peer-checked:ring-2 peer-checked:ring-sky-600/30 dark:border-gray-700 dark:peer-checked:bg-sky-500/10">
                                        <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ $p['nome'] }}</span>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $p['valor'] ? 'R$ '.number_format($p['valor'], 2, ',', '.').'/mês' : 'Preço a consultar' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1.5 text-xs text-gray-400">Você só paga depois dos {{ $diasTeste }} dias grátis. <a href="{{ route('home') }}#precos" class="text-sky-600 hover:underline dark:text-sky-400">Comparar planos</a></p>
                    </div>

                    <div class="border-t border-gray-100 pt-5 dark:border-gray-800">
                        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Seu parque</h2>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2"><x-input label="Nome do parque" name="empresa_nome" id="cadastro-empresa-nome" :value="old('empresa_nome')" required autofocus placeholder="Ex: Parque Aquático Praia Azul" /></div>
                            <div>
                                <label for="empresa_cnpj" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">CNPJ (opcional)</label>
                                <div class="flex gap-2">
                                    <input type="text" name="empresa_cnpj" id="empresa_cnpj" x-model="cnpj" value="{{ old('empresa_cnpj') }}" placeholder="00.000.000/0001-00" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 outline-none transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <button type="button" @click="consultar()" :disabled="consultando" class="shrink-0 rounded-lg border border-gray-300 px-3 text-sm font-medium hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:hover:bg-white/5">
                                        <span x-text="consultando ? '…' : 'Consultar'"></span>
                                    </button>
                                </div>
                                <p class="mt-1 text-xs" :class="erro ? 'text-rose-600' : 'text-gray-400'" x-text="erro || msg"></p>
                            </div>
                            <x-input label="Telefone (opcional)" name="empresa_telefone" id="cadastro-empresa-telefone" :value="old('empresa_telefone')" placeholder="(00) 00000-0000" />
                            <div class="sm:col-span-2"><x-input label="Nome da primeira unidade" name="unidade_nome" :value="old('unidade_nome', 'Unidade Sede')" required help="Você pode cadastrar outras unidades depois." /></div>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-5 dark:border-gray-800">
                        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Sua conta de administrador</h2>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2"><x-input label="Seu nome" name="admin_nome" :value="old('admin_nome')" required /></div>
                            <div class="sm:col-span-2"><x-input label="E-mail" type="email" name="admin_email" :value="old('admin_email')" required autocomplete="email" placeholder="seu@email.com" /></div>
                            <x-input label="Senha" type="password" name="admin_password" required autocomplete="new-password" />
                            <x-input label="Confirmar senha" type="password" name="admin_password_confirmation" required autocomplete="new-password" />
                        </div>
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-sky-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:ring-sky-500 disabled:opacity-50">Criar minha conta grátis</button>

                    <p class="text-center text-sm text-gray-500 dark:text-gray-400">Já tem uma conta? <a href="{{ route('login') }}" class="font-semibold text-sky-600 hover:underline dark:text-sky-400">Entrar</a></p>
                </form>
            </div>
        </section>

        <aside class="relative hidden overflow-hidden bg-sky-950 lg:flex lg:items-center lg:justify-center" aria-hidden="true">
            <div class="absolute inset-0 opacity-30" style="background-image: radial-gradient(circle at 20% 20%, #38bdf8 0, transparent 30%), radial-gradient(circle at 80% 75%, #0ea5e9 0, transparent 35%)"></div>
            <div class="absolute -left-24 top-1/3 h-72 w-72 rounded-full border border-white/10"></div>
            <div class="absolute -right-20 bottom-10 h-96 w-96 rounded-full border border-white/10"></div>
            <div class="relative max-w-lg px-12 text-center text-white">
                <span class="mx-auto grid h-20 w-20 place-items-center rounded-3xl bg-white/10 ring-1 ring-white/20 backdrop-blur">
                    <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="1.5" d="M3 16.5c2.5-2 4.5-2 7 0s4.5 2 7 0 3.5-2 4-1.5M4 12c2-1.5 4-1.5 6 0s4 1.5 6 0 3.5-1.5 4-1M6 7.5h12"/></svg>
                </span>
                <h2 class="mt-7 text-3xl font-bold tracking-tight">{{ config('app.name') }}</h2>
                <p class="mt-3 text-base leading-7 text-sky-100">Sua empresa, suas unidades, seu financeiro — tudo pronto em minutos.</p>
            </div>
        </aside>
    </main>
    <script>
        function consultaCnpjCadastro(url) {
            return {
                url,
                cnpj: @js(old('empresa_cnpj', '')),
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
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.erro = data.message || 'Não foi possível consultar o CNPJ.';
                            return;
                        }
                        if (data.cnpj) this.cnpj = data.cnpj;
                        const nome = document.getElementById('cadastro-empresa-nome') || document.querySelector('[name="empresa_nome"]');
                        const tel = document.getElementById('cadastro-empresa-telefone') || document.querySelector('[name="empresa_telefone"]');
                        if (nome && data.nome) nome.value = data.nome;
                        if (tel && data.telefone) tel.value = data.telefone;
                        this.msg = 'Dados preenchidos. Revise antes de continuar.';
                    } catch (e) {
                        this.erro = 'Falha de rede ao consultar o CNPJ.';
                    } finally {
                        this.consultando = false;
                    }
                },
            };
        }
    </script>
</body>
</html>
