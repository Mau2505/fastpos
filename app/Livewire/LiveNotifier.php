<?php

namespace App\Livewire;

use App\Models\PosNotification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class LiveNotifier extends Component
{
    public int $lastId = 0;

    public function mount(): void
    {
        $this->lastId = (int) (PosNotification::query()->max('id') ?? 0);
    }

    public function checkNotifications(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->is_active) {
            $this->skipRender();

            return;
        }

        $latestId = (int) (PosNotification::query()->max('id') ?? 0);
        if ($latestId <= $this->lastId) {
            $this->skipRender();

            return;
        }

        $query = PosNotification::query()
            ->select(['id', 'type', 'title', 'message', 'created_at'])
            ->where('id', '>', $this->lastId)
            ->where('created_at', '>=', now()->subHours(2))
            ->where(function ($q) use ($user): void {
                $q->whereNull('actor_id')
                    ->orWhere('actor_id', '!=', $user->id);
            });

        // Meseros escuchan 'order_preparing', 'order_ready' y 'order_paid'; Cajero y Admin escuchan todos los eventos
        if (! $user->canCharge()) {
            $query->whereIn('type', ['order_preparing', 'order_ready', 'order_paid']);
        }

        $notifications = $query
            ->orderBy('id')
            ->limit(4)
            ->get();

        $this->lastId = $latestId;

        if ($notifications->isEmpty()) {
            $this->skipRender();

            return;
        }

        $soundToPlay = null;

        foreach ($notifications as $notification) {
            $mappedSound = match ($notification->type) {
                'order_sent' => 'newOrder',
                'order_preparing' => 'sent',
                'order_ready' => 'orderReady',
                'order_paid' => 'orderPaid',
                'order_cancelled', 'order_modified' => 'alert',
                default => 'sent',
            };

            $this->dispatch(
                'pos-toast',
                type: $notification->type,
                title: $notification->title,
                message: $notification->message,
                time: ($notification->created_at ?? now())->format('h:i A'),
                sound: $mappedSound
            );

            // Priorizar orden más relevante si llegan varios eventos juntos
            if ($soundToPlay === null || $mappedSound === 'orderReady') {
                $soundToPlay = $mappedSound;
            }
        }

        if ($soundToPlay !== null) {
            $this->dispatch('pos-sound', type: $soundToPlay);
        }

        $this->skipRender();
    }

    public function render()
    {
        return view('livewire.live-notifier');
    }
}
