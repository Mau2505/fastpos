<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use Livewire\Component;

class KitchenBadge extends Component
{
    public int $activeCount = 0;

    public function mount(): void
    {
        $this->refreshCount();
    }

    #[On('inventory-updated')]
    #[On('kitchen-updated')]
    public function refreshCount(): void
    {
        if (! Schema::hasColumn('order_items', 'kitchen_status')) {
            $this->activeCount = 0;

            return;
        }

        $this->activeCount = Order::query()
            ->where(function (Builder $q): void {
                $q->where('status', 'open')
                    ->orWhere(function (Builder $pq): void {
                        $pq->where('status', 'paid')
                            ->where('paid_at', '>=', now()->subHours(2));
                    });
            })
            ->whereHas('items', function (Builder $q): void {
                $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
                    ->where('kitchen_status', '!=', 'none')
                    ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true));
            })
            ->count();
    }

    public function render()
    {
        return view('livewire.kitchen-badge');
    }
}
