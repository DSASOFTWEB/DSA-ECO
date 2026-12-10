@extends('layouts.app')

@section('titulo', 'Licença — '.$empresa->nome)

@section('conteudo')
    @php $faturaAberta = $faturas->firstWhere('status', 'pendente'); @endphp

    <div class="mb-4">
        <a href="{{ route('licencas.index') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-400">← Voltar para as licenças</a>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ $empresa->nome }}</h3>
                        <p class="text-xs text-gray-500">{{ $empresa->cnpj ?: 'Sem CNPJ' }} · {{ $empresa->email ?: 'sem e-mail' }} · {{ $empresa->telefone ?: 'sem telefone' }}</p>
                    </div>
                    @include('licencas._badge', ['situacao' => $situacao])
                </div>

                <form method="POST" action="{{ route('licencas.update', $empresa) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Mensalidade (R$)</label>
                        <input type="number" step="0.01" min="0" name="licenca_valor_mensal" value="{{ old('licenca_valor_mensal', $empresa->licenca_valor_mensal) }}" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Vencimento da licença</label>
                        <input type="date" name="licenca_vence_em" value="{{ old('licenca_vence_em', $empresa->licenca_vence_em?->toDateString()) }}" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Dias de tolerância</label>
                        <input type="number" min="0" max="60" name="licenca_dias_tolerancia" value="{{ old('licenca_dias_tolerancia', $empresa->licenca_dias_tolerancia ?? 5) }}" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>
                    <div class="sm:col-span-3 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-gray-500">
                            Deixe o vencimento em branco para não controlar a licença (nunca bloqueia).
                            @if ($bloqueiaEm)
                                Com a configuração atual, o acesso é bloqueado a partir de <strong>{{ $bloqueiaEm->format('d/m/Y') }}</strong> se não houver pagamento.
                            @endif
                        </p>
                        <button class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-semibold text-white hover:bg-brand-600">Salvar</button>
                    </div>
                </form>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-4 text-sm font-semibold text-gray-900 dark:text-white">Faturas</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr><th class="py-2 pr-4">Vencimento</th><th class="py-2 pr-4">Valor</th><th class="py-2 pr-4">Status</th><th class="py-2 pr-4">Pago em</th><th class="py-2 pr-4">Forma</th><th class="py-2">Licença até</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($faturas as $f)
                                <tr>
                                    <td class="py-2 pr-4">{{ $f->vencimento->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-4">R$ {{ number_format((float) $f->valor, 2, ',', '.') }}</td>
                                    <td class="py-2 pr-4"><x-status-badge :status="$f->status" /></td>
                                    <td class="py-2 pr-4">{{ $f->pago_em?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="py-2 pr-4">
                                        {{ $f->forma_pagamento ? str_replace('_', ' ', $f->forma_pagamento) : '—' }}
                                        @if ($f->registradoPor)<span class="block text-xs text-gray-500">por {{ $f->registradoPor->name }}</span>@endif
                                        @if ($f->observacoes)<span class="block text-xs text-gray-500">{{ $f->observacoes }}</span>@endif
                                    </td>
                                    <td class="py-2">{{ $f->licenca_ate?->format('d/m/Y') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-6 text-center text-gray-500">Nenhuma fatura ainda. Ela é criada quando a empresa abre "Minha licença" ou quando você registra/gera um pagamento.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Registrar pagamento</h3>
                <p class="mb-4 text-xs text-gray-500">Recebeu por fora? Dá baixa na fatura em aberto e soma <strong>30 dias</strong> à licença
                    (a partir do vencimento atual, ou de hoje se já venceu).</p>

                @if ($empresa->licenca_vence_em && (float) $empresa->licenca_valor_mensal > 0)
                    <form method="POST" action="{{ route('licencas.baixa', $empresa) }}" class="space-y-3" onsubmit="return confirm('Confirmar pagamento e somar 30 dias à licença?')">
                        @csrf
                        <select name="forma_pagamento" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="pix_manual">Pix (conferido manualmente)</option>
                            <option value="transferencia">Transferência</option>
                            <option value="boleto">Boleto</option>
                            <option value="cartao">Cartão</option>
                            <option value="dinheiro">Dinheiro</option>
                            <option value="cortesia">Cortesia (sem cobrança)</option>
                        </select>
                        <input type="text" name="observacoes" maxlength="255" placeholder="Observação (opcional)" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <button class="h-11 w-full rounded-lg bg-emerald-600 text-sm font-semibold text-white hover:bg-emerald-700">Registrar pagamento (+30 dias)</button>
                    </form>

                    <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <form method="POST" action="{{ route('licencas.pix', $empresa) }}">
                            @csrf
                            <button class="h-11 w-full rounded-lg border border-brand-300 text-sm font-semibold text-brand-700 hover:bg-brand-50 dark:border-brand-500/40 dark:text-brand-300 dark:hover:bg-brand-500/10">Gerar Pix para enviar ao cliente</button>
                        </form>
                        @if ($faturaAberta?->pixValido())
                            <label class="mt-3 block text-xs font-medium text-slate-500">Pix copia e cola (válido até {{ $faturaAberta->pix_expira_em->format('d/m H:i') }})</label>
                            <textarea readonly rows="4" onclick="this.select()" class="mt-1 w-full rounded-lg border border-slate-300 p-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ $faturaAberta->pix_copia_cola }}</textarea>
                        @endif
                    </div>
                @else
                    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">Defina a mensalidade e o vencimento da licença primeiro.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
