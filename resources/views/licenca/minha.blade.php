@extends('layouts.app')

@section('titulo', 'Minha licença')

@section('conteudo')
    @if ($situacao === 'bloqueada')
        <div class="mb-6 rounded-2xl border border-rose-300 bg-rose-50 p-5 text-sm text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-300">
            <p class="text-base font-semibold">Acesso ao sistema bloqueado</p>
            <p class="mt-1">A licença venceu em {{ $empresa->licenca_vence_em->format('d/m/Y') }} e o prazo de tolerância terminou.
                Pague a fatura abaixo pelo Pix — assim que o pagamento for confirmado, o acesso é liberado automaticamente.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Licença do sistema</h3>
                    @include('licencas._badge', ['situacao' => $situacao])
                </div>

                @if ($situacao === 'sem_controle')
                    <p class="text-sm text-gray-500">Sua licença não possui cobrança configurada. Em caso de dúvidas, fale com o suporte.</p>
                @else
                    <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-400">{{ $historico->isEmpty() && $empresa->trial_termina_em ? 'Teste grátis até' : 'Válida até' }}</dt><dd class="text-lg font-semibold text-gray-900 dark:text-white">{{ $empresa->licenca_vence_em->format('d/m/Y') }}</dd></div>
                        <div><dt class="text-slate-400">Mensalidade</dt><dd class="text-lg font-semibold text-gray-900 dark:text-white">{{ $empresa->licenca_valor_mensal ? 'R$ '.number_format((float) $empresa->licenca_valor_mensal, 2, ',', '.') : 'a definir' }}</dd></div>
                        @if ($situacao !== 'bloqueada' && $bloqueiaEm)
                            <div><dt class="text-slate-400">Bloqueio se não pagar</dt><dd>{{ $bloqueiaEm->format('d/m/Y') }}</dd></div>
                        @endif
                    </dl>
                @endif
            </div>

            @if (! $fatura && $situacao !== 'sem_controle')
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                    O valor da sua mensalidade ainda não foi definido. Fale com o suporte da DSA para receber a cobrança e continuar usando o sistema.
                </div>
            @endif

            @if ($fatura)
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Fatura em aberto</h3>
                    <p class="mb-4 text-sm text-gray-500">
                        R$ {{ number_format((float) $fatura->valor, 2, ',', '.') }} — vencimento {{ $fatura->vencimento->format('d/m/Y') }}.
                        Pagando, a licença é renovada por mais {{ \App\Services\LicencaService::DIAS_POR_PAGAMENTO }} dias.
                    </p>

                    @if ($fatura->pixValido())
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                            @if ($fatura->pix_qr_base64)
                                <img src="data:image/png;base64,{{ $fatura->pix_qr_base64 }}" alt="QR Code Pix" class="h-52 w-52 shrink-0 rounded-xl border border-gray-200 bg-white p-2">
                            @endif
                            <div class="min-w-0 flex-1" x-data="{ copiado: false }">
                                <label class="mb-1 block text-xs font-medium text-slate-500">Pix copia e cola</label>
                                <textarea x-ref="pix" readonly rows="5" class="w-full rounded-lg border border-slate-300 p-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ $fatura->pix_copia_cola }}</textarea>
                                <button type="button" @click="navigator.clipboard.writeText($refs.pix.value); copiado = true; setTimeout(() => copiado = false, 2000)" class="mt-2 h-10 rounded-lg border border-brand-300 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50 dark:border-brand-500/40 dark:text-brand-300">
                                    <span x-text="copiado ? 'Copiado!' : 'Copiar código'"></span>
                                </button>
                                <p class="mt-2 text-xs text-gray-500">Válido até {{ $fatura->pix_expira_em->format('d/m/Y H:i') }}.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('licenca.verificar') }}" class="mt-5">
                            @csrf
                            <button class="h-11 rounded-lg bg-emerald-600 px-5 text-sm font-semibold text-white hover:bg-emerald-700">Já paguei — verificar pagamento</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('licenca.pix') }}">
                            @csrf
                            <button class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-semibold text-white hover:bg-brand-600">Gerar Pix para pagamento</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h3 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">Pagamentos recentes</h3>
            @forelse ($historico as $pago)
                <div class="flex justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                    <span>{{ $pago->pago_em?->format('d/m/Y') }}</span>
                    <span class="font-medium">R$ {{ number_format((float) $pago->valor, 2, ',', '.') }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">Nenhum pagamento registrado ainda.</p>
            @endforelse
        </div>
    </div>
@endsection
