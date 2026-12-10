@extends('layouts.app')

@section('titulo', 'Licenças das Empresas')

@section('conteudo')
    @php
        $cards = [
            ['novas', 'Novos cadastros (7 dias)', 'text-sky-600 dark:text-sky-400'],
            ['em_dia', 'Em dia', 'text-emerald-600 dark:text-emerald-400'],
            ['vencendo', 'Vencendo (5 dias)', 'text-amber-600 dark:text-amber-400'],
            ['tolerancia', 'Vencidas (tolerância)', 'text-orange-600 dark:text-orange-400'],
            ['bloqueada', 'Bloqueadas', 'text-rose-600 dark:text-rose-400'],
            ['sem_controle', 'Sem controle', 'text-gray-600 dark:text-gray-400'],
        ];
    @endphp

    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($cards as [$chave, $rotulo, $corValor])
            <a href="{{ route('licencas.index', request('situacao') === $chave ? [] : ['situacao' => $chave]) }}"
               class="rounded-2xl border bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:bg-gray-900
                      {{ request('situacao') === $chave ? 'border-brand-500 ring-2 ring-brand-500/30' : 'border-gray-200 dark:border-gray-800' }}">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $rotulo }}</p>
                <p class="mt-2 text-3xl font-bold {{ $corValor }}">{{ $resumo[$chave] ?? 0 }}</p>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        @if (request('situacao'))<input type="hidden" name="situacao" value="{{ request('situacao') }}">@endif
        <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Buscar por nome ou CNPJ" class="w-72 rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-700 outline-none focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
        <button class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Buscar</button>
        @if (request()->hasAny(['busca', 'situacao']))
            <a href="{{ route('licencas.index') }}" class="px-2 py-2.5 text-sm text-gray-500 hover:underline">Limpar</a>
        @endif
        <a href="{{ route('licencas.configuracoes') }}" class="ml-auto rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">⚙ Configurações (Mercado Pago e novos cadastros)</a>
    </form>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-white/[0.03] dark:text-gray-400">
                    <tr>
                        <th class="px-5 py-3">Empresa</th>
                        <th class="px-5 py-3">Mensalidade</th>
                        <th class="px-5 py-3">Vencimento</th>
                        <th class="px-5 py-3">Situação</th>
                        <th class="px-5 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($empresas as $empresa)
                        <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3">
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ $empresa->nome }}
                                    @if (isset($novas[$empresa->id]))<span class="ml-1 rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">Novo</span>@endif
                                    @if (isset($emTeste[$empresa->id]))<span class="ml-1 rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">Em teste</span>@endif
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ $empresa->cnpj ?: '—' }} · {{ $empresa->email ?: 'sem e-mail' }}{{ $empresa->telefone ? ' · '.$empresa->telefone : '' }}
                                    · cadastro {{ $empresa->created_at?->format('d/m/Y') }}
                                    @if($empresa->status !== 'ativo') · <span class="text-rose-500">{{ $empresa->status }}</span>@endif
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                {{ $empresa->licenca_valor_mensal !== null ? 'R$ '.number_format((float) $empresa->licenca_valor_mensal, 2, ',', '.') : '—' }}
                                @if ($nomePlano = \App\Support\PlanosSaas::nome($empresa->plano_saas))
                                    <span class="block text-xs text-gray-500">Plano {{ $nomePlano }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if ($empresa->licenca_vence_em)
                                    {{ $empresa->licenca_vence_em->format('d/m/Y') }}
                                    <span class="block text-xs text-gray-500">
                                        @php $dias = (int) now()->startOfDay()->diffInDays($empresa->licenca_vence_em->copy()->startOfDay(), false); @endphp
                                        {{ $dias > 0 ? "em {$dias} dia(s)" : ($dias === 0 ? 'hoje' : 'há '.abs($dias).' dia(s)') }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3">@include('licencas._badge', ['situacao' => $situacoes[$empresa->id]])</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('licencas.edit', $empresa) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">Gerenciar</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">Nenhuma empresa encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
