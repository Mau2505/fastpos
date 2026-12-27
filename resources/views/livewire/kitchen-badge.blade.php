<span class="inline-flex items-center">
    @if ($activeCount > 0)
        <span class="ml-0.5 inline-flex items-center justify-center min-w-[1.35rem] h-5 px-1.5 rounded-full text-[11px] font-mono font-bold bg-amber-400 text-stone-950 shadow-sm"
              title="{{ $activeCount }} comanda(s) en preparación">
            {{ $activeCount }}
        </span>
    @endif
</span>
