<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class UserSwitcher extends Component
{
    public ?int $selectedUserId = null;

    public function mount(): void
    {
        $this->selectedUserId = Auth::id();
    }

    public function updatedSelectedUserId($value): void
    {
        $userId = (int) $value;
        $user = User::find($userId);

        if (! $user) {
            return;
        }

        Auth::loginUsingId($user->id);
        session()->put('active_user_id', $user->id);

        // Recargar la vista actual para reflejar permisos y bloqueos del nuevo usuario
        $this->redirect(request()->header('Referer', route('pos.tables')), navigate: true);
    }

    public function render()
    {
        $users = User::query()
            ->whereIn('email', ['admin@pos.local', 'cajera@pos.local', 'mesero1@pos.local'])
            ->get()
            ->sortBy(fn (User $u) => match ($u->role) {
                'admin' => 0,
                'cajero' => 1,
                default => 2,
            })
            ->values();

        if ($users->isEmpty()) {
            $users = User::query()->orderBy('id')->get();
        }

        return view('livewire.user-switcher', [
            'users' => $users,
        ]);
    }
}
