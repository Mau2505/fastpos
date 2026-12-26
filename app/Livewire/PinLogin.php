<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Acceso POS')]
class PinLogin extends Component
{
    public ?int $selectedUserId = null;

    public string $pin = '';

    public ?string $errorMessage = null;

    public function mount()
    {
        if (Auth::check() && Auth::user()->is_active) {
            return $this->redirectRoute('pos.tables', navigate: true);
        }

        if (session()->has('login_error')) {
            $this->errorMessage = (string) session('login_error');
        }
    }

    public function selectUser(int $userId): void
    {
        $user = User::query()
            ->where('id', $userId)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            $this->errorMessage = 'Este usuario no se encuentra activo.';

            return;
        }

        $this->selectedUserId = $user->id;
        $this->pin = '';
        $this->errorMessage = null;
    }

    public function backToUsers(): void
    {
        $this->selectedUserId = null;
        $this->pin = '';
        $this->errorMessage = null;
    }

    public function appendDigit(string $digit): void
    {
        if (! $this->selectedUserId || ! ctype_digit($digit) || strlen($digit) !== 1) {
            return;
        }

        if (strlen($this->pin) >= 4) {
            return;
        }

        $this->errorMessage = null;
        $this->pin .= $digit;

        if (strlen($this->pin) === 4) {
            $this->submitPin();
        }
    }

    public function backspace(): void
    {
        if ($this->pin !== '') {
            $this->pin = substr($this->pin, 0, -1);
            $this->errorMessage = null;
        }
    }

    public function clearPin(): void
    {
        $this->pin = '';
        $this->errorMessage = null;
    }

    public function submitPin()
    {
        if (! $this->selectedUserId) {
            $this->errorMessage = 'Selecciona un usuario primero.';

            return null;
        }

        if (strlen($this->pin) !== 4 || ! ctype_digit($this->pin)) {
            $this->errorMessage = 'Ingresa tu PIN de 4 dígitos.';

            return null;
        }

        $user = User::query()
            ->where('id', $this->selectedUserId)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            $this->errorMessage = 'Usuario inactivo o no disponible.';
            $this->pin = '';
            $this->selectedUserId = null;

            return null;
        }

        if (! $user->verifyPin($this->pin)) {
            $this->errorMessage = 'PIN incorrecto. Inténtalo de nuevo.';
            $this->pin = '';

            return null;
        }

        Auth::login($user);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return $this->redirectRoute('pos.tables', navigate: true);
    }

    public function render()
    {
        $settings = BusinessSetting::current();

        $activeUsers = User::query()
            ->where('is_active', true)
            ->get()
            ->sortBy(fn (User $u) => [
                match ($u->role) {
                    'admin' => 0,
                    'cajero' => 1,
                    default => 2,
                },
                $u->name,
            ])
            ->values();

        $selectedUser = $this->selectedUserId
            ? $activeUsers->firstWhere('id', $this->selectedUserId)
            : null;

        return view('livewire.pin-login', [
            'settings' => $settings,
            'activeUsers' => $activeUsers,
            'selectedUser' => $selectedUser,
        ]);
    }
}
