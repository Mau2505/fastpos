<div class="flex items-center">
    @if ($users->isNotEmpty())
        <label for="pos-user-switcher" class="sr-only">Usuario activo</label>
        <div class="relative flex items-center bg-white/10 hover:bg-white/15 border border-white/10 rounded-full px-2.5 py-1.5 transition">
            <span class="w-2 h-2 rounded-full bg-emerald-400 mr-1.5 shrink-0"></span>
            <select id="pos-user-switcher"
                    wire:model.live="selectedUserId"
                    class="bg-transparent text-xs font-semibold text-white focus:outline-none cursor-pointer pr-1">
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" class="bg-[#121417] text-white">
                        {{ $u->name }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
</div>
