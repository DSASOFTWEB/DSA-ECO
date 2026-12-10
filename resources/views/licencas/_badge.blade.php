@php
    [$rotulo, $classes] = match ($situacao) {
        'em_dia' => ['Em dia', 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400'],
        'vencendo' => ['Vencendo', 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400'],
        'tolerancia' => ['Vencida (tolerância)', 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400'],
        'bloqueada' => ['Bloqueada', 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400'],
        default => ['Sem controle', 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400'],
    };
@endphp
<span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $classes }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $rotulo }}
</span>
