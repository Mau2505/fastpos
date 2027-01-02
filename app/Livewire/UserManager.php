<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Gestión de Equipo')]
class UserManager extends Component
{
    public bool $showModal = false;

    public ?int $editingUserId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'mesero';

    public string $pin = '';

    public bool $isActive = true;

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount()
    {
        if (! Auth::user()?->isAdmin()) {
            session()->flash('pos_alert', 'Solo el administrador puede gestionar el equipo de empleados.');

            return $this->redirectRoute('pos.tables', navigate: true);
        }
    }

    public function openCreateModal(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->resetValidation();
        $this->errorMessage = null;
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->role = 'mesero';
        $this->pin = '';
        $this->isActive = true;
        $this->showModal = true;
    }

    public function openEditModal(int $userId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->resetValidation();
        $this->errorMessage = null;

        $user = User::findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role ?: 'mesero';
        $this->pin = '';
        $this->isActive = (bool) $user->is_active;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->errorMessage = null;
    }

    public function toggleActive(int $userId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        if ($userId === Auth::id()) {
            $this->errorMessage = 'No puedes desactivar tu propio usuario administrador.';

            return;
        }

        $user = User::findOrFail($userId);
        $user->is_active = ! $user->is_active;
        $user->save();

        $this->errorMessage = null;
        $this->feedbackMessage = $user->is_active
            ? "Empleado «{$user->name}» activado."
            : "Empleado «{$user->name}» desactivado.";
    }

    public function saveUser(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $isEditingSelf = $this->editingUserId !== null && $this->editingUserId === Auth::id();

        if ($isEditingSelf) {
            if (! $this->isActive) {
                $this->errorMessage = 'No puedes desactivar tu propio usuario.';

                return;
            }
            if ($this->role !== 'admin') {
                $this->errorMessage = 'No puedes quitarte el rol de administrador a ti mismo.';

                return;
            }
        }

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($this->editingUserId),
            ],
            'role' => ['required', 'in:admin,cajero,mesero,cocina'],
            'isActive' => ['boolean'],
            'pin' => $this->editingUserId
                ? ['nullable', 'digits:4']
                : ['required', 'digits:4'],
        ];

        $validated = $this->validate($rules, [
            'name.required' => 'El nombre del empleado es obligatorio.',
            'email.email' => 'Ingresa un correo válido o déjalo vacío para generarlo.',
            'email.unique' => 'Ya existe un empleado con ese correo.',
            'pin.required' => 'El PIN de 4 dígitos es obligatorio.',
            'pin.digits' => 'El PIN debe tener exactamente 4 dígitos numéricos.',
        ]);

        $email = trim((string) ($validated['email'] ?? ''));
        if ($email === '') {
            $email = $this->generateUniqueEmail($validated['name'], $this->editingUserId);
        }

        if ($this->editingUserId) {
            $user = User::findOrFail($this->editingUserId);
            $updates = [
                'name' => trim($validated['name']),
                'email' => $email,
                'role' => $validated['role'],
                'is_active' => (bool) $validated['isActive'],
            ];

            if (! empty($validated['pin'])) {
                $updates['pin_hash'] = Hash::make($validated['pin']);
            }

            $user->forceFill($updates)->save();
            $this->feedbackMessage = "Empleado «{$user->name}» actualizado correctamente.";
        } else {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => $email,
                'role' => $validated['role'],
                'password' => Hash::make(Str::random(24)),
                'pin_hash' => Hash::make($validated['pin']),
                'is_active' => (bool) $validated['isActive'],
            ]);
            $this->feedbackMessage = "Empleado «{$user->name}» creado con acceso por PIN.";
        }

        $this->errorMessage = null;
        $this->showModal = false;
    }

    protected function generateUniqueEmail(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name, '.') ?: 'empleado';
        $candidate = "{$slug}@pos.local";
        $counter = 1;

        while (User::query()
            ->where('email', $candidate)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $counter++;
            $candidate = "{$slug}{$counter}@pos.local";
        }

        return $candidate;
    }

    public function render()
    {
        $users = User::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('livewire.user-manager', [
            'users' => $users,
            'currentUserId' => Auth::id(),
        ]);
    }
}
