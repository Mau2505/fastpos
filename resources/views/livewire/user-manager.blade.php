<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">Equipo y Accesos por PIN</h1>
            <p class="text-sm text-stone-500 dark:text-stone-400 mt-0.5">
                Administra empleados, roles y PINs de 4 dígitos sin perder el historial de ventas ni turnos.
            </p>
        </div>

        <button type="button" wire:click="openCreateModal"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
            <span>+ Nuevo Empleado</span>
        </button>
    </div>

    @if ($feedbackMessage)
        <div class="px-4 py-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 text-sm font-semibold flex items-center justify-between">
            <span>&#10003; {{ $feedbackMessage }}</span>
            <button wire:click="$set('feedbackMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="px-4 py-3 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm font-semibold flex items-center justify-between">
            <span>{{ $errorMessage }}</span>
            <button wire:click="$set('errorMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    <div class="bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 dark:divide-[#292522] text-sm">
                <thead class="bg-[#F7F5F2] dark:bg-[#121110] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                    <tr>
                        <th class="px-5 py-3.5 text-left">Empleado</th>
                        <th class="px-5 py-3.5 text-center">Rol</th>
                        <th class="px-5 py-3.5 text-center">Estado</th>
                        <th class="px-5 py-3.5 text-left">Creado</th>
                        <th class="px-5 py-3.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-[#292522]">
                    @foreach ($users as $u)
                        @php
                            $isSelf = $u->id === $currentUserId;
                            $roleBadge = match (true) {
                                $u->isAdmin() => 'bg-amber-50 dark:bg-amber-950/50 text-[#92400E] dark:text-amber-300 border-amber-200 dark:border-amber-800',
                                $u->isCashier() => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                                $u->isKitchen() => 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800',
                                default => 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300 border-stone-200 dark:border-stone-700',
                            };
                        @endphp
                        <tr class="hover:bg-[#F7F5F2] dark:hover:bg-white/5 transition {{ ! $u->is_active ? 'opacity-65' : '' }}">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-[#181614] text-white font-bold text-sm flex items-center justify-center shrink-0">
                                        {{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-stone-900 dark:text-stone-100 flex items-center gap-1.5">
                                            <span>{{ $u->name }}</span>
                                            @if ($isSelf)
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#B45309] dark:bg-[#D97706] text-white">Tú</span>
                                            @endif
                                        </div>
                                        <div class="text-xs font-mono text-stone-400">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $roleBadge }}">
                                    {{ $u->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if ($u->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Activo
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Inactivo
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs font-mono text-stone-500 dark:text-stone-400 whitespace-nowrap">
                                {{ $u->created_at?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openEditModal({{ $u->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-stone-100 dark:bg-stone-800 hover:bg-stone-900 dark:hover:bg-[#B45309] text-stone-700 dark:text-stone-200 hover:text-white text-xs font-semibold transition cursor-pointer">
                                        Editar
                                    </button>
                                    @if (! $isSelf)
                                        <button type="button" wire:click="toggleActive({{ $u->id }})"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $u->is_active ? 'bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white' : 'bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-300 hover:text-white' }}">
                                            {{ $u->is_active ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Crear / Editar Empleado --}}
    @if ($showModal)
        @php $isEditingSelf = $editingUserId !== null && $editingUserId === $currentUserId; @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between">
                    <h2 class="text-lg font-bold">{{ $editingUserId ? 'Editar Empleado' : 'Nuevo Empleado' }}</h2>
                    <button wire:click="closeModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="saveUser" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">Nombre</label>
                        <input type="text" wire:model="name" placeholder="Ej: Camilo Mesero"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                        @error('name') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">Email (opcional)</label>
                        <input type="email" wire:model="email" placeholder="Se genera automáticamente si lo dejas vacío"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                        @error('email') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">Rol</label>
                            <select wire:model="role" @disabled($isEditingSelf)
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-semibold disabled:opacity-60">
                                <option value="mesero" class="bg-white dark:bg-[#121110]">Mesero</option>
                                <option value="cajero" class="bg-white dark:bg-[#121110]">Cajero</option>
                                <option value="cocina" class="bg-white dark:bg-[#121110]">Cocina (KDS)</option>
                                <option value="admin" class="bg-white dark:bg-[#121110]">Admin</option>
                            </select>
                            @if ($isEditingSelf)
                                <p class="text-[11px] text-stone-400 mt-1">Tu rol admin está protegido.</p>
                            @endif
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                                {{ $editingUserId ? 'Nuevo PIN (4 díg.)' : 'PIN (4 dígitos)' }}
                            </label>
                            <input type="password" inputmode="numeric" maxlength="4" wire:model="pin"
                                   placeholder="{{ $editingUserId ? 'Dejar vacío' : '••••' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold tracking-widest focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                            @error('pin') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2.5 {{ $isEditingSelf ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }}">
                            <input type="checkbox" wire:model="isActive" @disabled($isEditingSelf)
                                   class="w-4 h-4 rounded text-[#B45309] focus:ring-amber-600/40">
                            <span class="text-sm font-semibold text-stone-800 dark:text-stone-200">Empleado activo (puede iniciar sesión)</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            {{ $editingUserId ? 'Guardar Cambios' : 'Crear Empleado' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
