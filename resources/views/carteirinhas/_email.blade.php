{{--
    Formulário "Enviar por e-mail" da carteirinha. E-mail já preenchido com
    o do titular; no titular com dependentes, opção de mandar a família
    inteira num PDF só. Parâmetro: $carteirinha.
--}}
@php
    $clienteBase = $carteirinha->cliente ?? $carteirinha->dependente?->cliente;
    $tamanhoFamilia = $clienteBase
        ? collect([$clienteBase->carteirinha])->merge($clienteBase->dependentes->pluck('carteirinha'))->filter()->unique('id')->count()
        : 1;
@endphp
<form method="POST" action="{{ route('carteirinhas.email', $carteirinha) }}"
      class="flex flex-wrap items-center justify-end gap-2 text-left"
      onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Enviando...'">
    @csrf
    <input type="email" name="email" required value="{{ $clienteBase?->email }}" placeholder="cliente@email.com"
           class="h-9 w-56 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 outline-none focus:border-brand-500 dark:border-gray-700 dark:text-white/90">
    @if ($tamanhoFamilia > 1)
        <label class="flex items-center gap-1.5 text-xs font-medium text-gray-600 dark:text-gray-300">
            <input type="checkbox" name="familia" value="1" @checked($carteirinha->cliente_id) class="rounded border-gray-300">
            Família inteira ({{ $tamanhoFamilia }})
        </label>
    @endif
    <button class="h-9 rounded-lg bg-sky-600 px-4 text-sm font-semibold text-white hover:bg-sky-700">Enviar</button>
    <p class="w-full text-right text-[11px] font-normal text-gray-400">Vai como PDF anexo no e-mail.</p>
</form>
