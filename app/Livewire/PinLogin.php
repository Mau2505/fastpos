<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Acceso POS')]
class PinLogin extends Component
{
    public string $loginMode = 'pin';

    public ?int $selectedUserId = null;

    public string $pin = '';

    public string $email = '';

    public string $password = '';

    public ?string $errorMessage = null;

    public function mount()
    {
        if (Auth::check() && Auth::user()->is_active) {
            $targetRoute = Auth::user()->isKitchen() ? 'kitchen.display' : 'pos.tables';

            return $this->redirectRoute($targetRoute, navigate: true);
        }

        if (session()->has('login_error')) {
            $this->errorMessage = (string) session('login_error');
        }
    }

    public function switchMode(string $mode): void
    {
        if (! in_array($mode, ['pin', 'credentials'], true)) {
            return;
        }

        $this->loginMode = $mode;
        $this->errorMessage = null;
        $this->pin = '';
        $this->password = '';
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

    protected function throttleKey(int $userId): string
    {
        return 'pin-login:' . $userId . '|' . request()->ip();
    }

    protected function credentialsThrottleKey(string $identifier): string
    {
        return 'credentials-login:' . mb_strtolower(trim($identifier)) . '|' . request()->ip();
    }

    protected function completeLogin(User $user)
    {
        Auth::login($user);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        $hour = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 12 => 'Buenos días',
            $hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        $roleLabel = match ($user->role) {
            'admin' => 'Administrador',
            'cajero' => 'Cajero',
            'cocina' => 'Cocina',
            default => 'Mesero',
        };

        session()->flash('welcome_toast', [
            'greeting' => $greeting,
            'user_name' => $user->name,
            'role_label' => $roleLabel,
            'time' => now()->format('h:i A'),
        ]);

        $this->dispatch('login-success');

        $targetRoute = $user->isKitchen() ? 'kitchen.display' : 'pos.tables';

        return $this->redirectRoute($targetRoute, navigate: true);
    }

    public function submitPin()
    {
        if (! $this->selectedUserId) {
            $this->errorMessage = 'Selecciona un usuario primero.';

            return null;
        }

        $throttleKey = $this->throttleKey($this->selectedUserId);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->errorMessage = "Demasiados intentos fallidos. Espera {$seconds} segundos antes de volver a intentar.";
            $this->pin = '';
            $this->dispatch('login-error');

            return null;
        }

        if (strlen($this->pin) !== 4 || ! ctype_digit($this->pin)) {
            $this->errorMessage = 'Ingresa tu PIN de 4 dígitos.';
            $this->dispatch('login-error');

            return null;
        }

        $user = User::query()
            ->where('id', $this->selectedUserId)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);
            $this->errorMessage = 'Usuario inactivo o no disponible.';
            $this->pin = '';
            $this->selectedUserId = null;
            $this->dispatch('login-error');

            return null;
        }

        if (! $user->verifyPin($this->pin)) {
            RateLimiter::hit($throttleKey, 60);
            $this->pin = '';

            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                $seconds = RateLimiter::availableIn($throttleKey);
                $this->errorMessage = "Demasiados intentos fallidos. Espera {$seconds} segundos antes de volver a intentar.";
            } else {
                $remaining = RateLimiter::retriesLeft($throttleKey, 5);
                $this->errorMessage = "PIN incorrecto. Inténtalo de nuevo. Te quedan {$remaining} intento(s).";
            }

            $this->dispatch('login-error');

            return null;
        }

        RateLimiter::clear($throttleKey);

        return $this->completeLogin($user);
    }

    public function submitCredentials()
    {
        $identifier = trim($this->email);
        $password = $this->password;

        if ($identifier === '' || $password === '') {
            $this->errorMessage = 'Ingresa tu correo o usuario y tu contraseña.';
            $this->dispatch('login-error');

            return null;
        }

        $throttleKey = $this->credentialsThrottleKey($identifier);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->errorMessage = "Demasiados intentos fallidos. Espera {$seconds} segundos antes de volver a intentar.";
            $this->password = '';
            $this->dispatch('login-error');

            return null;
        }

        $candidateEmail = mb_strtolower($identifier);
        if (! str_contains($candidateEmail, '@')) {
            $matchedUser = User::query()
                ->where('is_active', true)
                ->whereRaw('LOWER(name) = ?', [$candidateEmail])
                ->first();
            $candidateEmail = $matchedUser?->email ?? $candidateEmail;
        }

        $authenticated = Auth::attempt([
            'email' => $candidateEmail,
            'password' => $password,
            'is_active' => true,
        ]);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);
            $this->password = '';

            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                $seconds = RateLimiter::availableIn($throttleKey);
                $this->errorMessage = "Demasiados intentos fallidos. Espera {$seconds} segundos antes de volver a intentar.";
            } else {
                $remaining = RateLimiter::retriesLeft($throttleKey, 5);
                $this->errorMessage = "Credenciales incorrectas o usuario inactivo. Te quedan {$remaining} intento(s).";
            }

            $this->dispatch('login-error');

            return null;
        }

        RateLimiter::clear($throttleKey);

        /** @var User $user */
        $user = Auth::user();

        return $this->completeLogin($user);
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
                    'mesero' => 2,
                    'cocina' => 3,
                    default => 4,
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
