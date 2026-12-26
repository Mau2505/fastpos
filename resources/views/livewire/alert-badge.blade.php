<span class="inline-flex items-center">
    @if ($criticalCount > 0)
        <span class="ml-0.5 inline-flex items-center justify-center min-w-[1.35rem] h-5 px-1.5 rounded-full text-[11px] font-mono font-bold bg-rose-600 text-white shadow-sm"
              title="{{ $criticalCount }} crítico(s) y {{ $alertCount - $criticalCount }} en alerta">
            {{ $alertCount }}
        </span>
    @elseif ($alertCount > 0)
        <span class="ml-0.5 inline-flex items-center justify-center min-w-[1.35rem] h-5 px-1.5 rounded-full text-[11px] font-mono font-bold bg-amber-400 text-stone-950 shadow-sm"
              title="{{ $alertCount }} insumo(s) en alerta baja">
            {{ $alertCount }}
        </span>
    @else
        <span class="ml-0.5 inline-flex items-center justify-center min-w-[1.35rem] h-5 px-1.5 rounded-full text-[11px] font-mono font-bold bg-emerald-600 text-white"
              title="Todos los insumos en nivel óptimo">
            0
        </span>
    @endif
</span>
