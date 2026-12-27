<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Cocina en Vivo (KDS)')]
class KitchenDisplay extends Component
{
    public string $viewMode = 'active';

    /** @var array<int, int> */
    public array $knownItemIds = [];

    public ?string $feedbackMessage = null;

    public function mount(): void
    {
        $this->knownItemIds = $this->fetchActiveItemIds();
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['active', 'completed'], true) ? $mode : 'active';
    }

    /**
     * Alterna el estado individual de un platillo entre 'queued' y 'preparing'.
     */
    public function toggleItemStatus(int $itemId): void
    {
        $item = OrderItem::query()
            ->whereKey($itemId)
            ->where('status', 'sent')
            ->first();

        if (! $item) {
            return;
        }

        if ($item->kitchen_status === 'queued') {
            $item->forceFill(['kitchen_status' => 'preparing'])->save();
        } elseif ($item->kitchen_status === 'preparing') {
            $item->forceFill(['kitchen_status' => 'queued'])->save();
        } else {
            $item->forceFill([
                'kitchen_status' => 'queued',
                'kitchen_ready_at' => null,
            ])->save();
        }

        $this->dispatch('kitchen-updated');
    }

    /**
     * Marca un platillo individual como listo ('ready').
     */
    public function markItemReady(int $itemId): void
    {
        $item = OrderItem::query()
            ->whereKey($itemId)
            ->where('status', 'sent')
            ->whereIn('kitchen_status', ['queued', 'preparing'])
            ->first();

        if (! $item) {
            return;
        }

        $item->forceFill([
            'kitchen_status' => 'ready',
            'kitchen_ready_at' => now(),
        ])->save();

        $tableName = Order::query()->whereKey($item->order_id)->value('table_name') ?? "Orden #{$item->order_id}";
        PosNotification::record(
            'order_ready',
            'Comida Lista',
            "Cocina marcó lista la comida de {$tableName}",
            Auth::id()
        );

        $this->dispatch('kitchen-updated');
    }

    /**
     * Marca todos los platillos activos de una comanda como listos ('ready').
     */
    public function markOrderReady(int $orderId): void
    {
        $updated = OrderItem::query()
            ->where('order_id', $orderId)
            ->where('status', 'sent')
            ->whereIn('kitchen_status', ['queued', 'preparing'])
            ->update([
                'kitchen_status' => 'ready',
                'kitchen_ready_at' => now(),
            ]);

        if ($updated > 0) {
            $tableName = Order::query()->whereKey($orderId)->value('table_name') ?? "Orden #{$orderId}";
            PosNotification::record(
                'order_ready',
                'Comida Lista',
                "Cocina marcó lista la comida de {$tableName}",
                Auth::id()
            );

            $this->feedbackMessage = "Comanda #{$orderId} marcada como lista.";
            $this->dispatch('kitchen-updated');
        }
    }

    /**
     * Devuelve una comanda completada recientemente a la cola activa ('queued').
     */
    public function undoOrderReady(int $orderId): void
    {
        $updated = OrderItem::query()
            ->where('order_id', $orderId)
            ->where('status', 'sent')
            ->where('kitchen_status', 'ready')
            ->update([
                'kitchen_status' => 'queued',
                'kitchen_ready_at' => null,
            ]);

        if ($updated > 0) {
            $this->knownItemIds = $this->fetchActiveItemIds();
            $this->feedbackMessage = "Comanda #{$orderId} devuelta a cocina.";
            $this->dispatch('kitchen-updated');
        }
    }

    protected function eligibleOrdersQuery(): Builder
    {
        return Order::query()->where(function (Builder $q): void {
            $q->where('status', 'open')
                ->orWhere(function (Builder $pq): void {
                    $pq->where('status', 'paid')
                        ->where('paid_at', '>=', now()->subHours(2));
                });
        });
    }

    /**
     * @return array<int, int>
     */
    protected function fetchActiveItemIds(): array
    {
        return OrderItem::query()
            ->where('status', 'sent')
            ->whereIn('kitchen_status', ['queued', 'preparing'])
            ->where('kitchen_status', '!=', 'none')
            ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
            ->whereHas('order', function (Builder $q): void {
                $q->where('status', 'open')
                    ->orWhere(function (Builder $pq): void {
                        $pq->where('status', 'paid')
                            ->where('paid_at', '>=', now()->subHours(2));
                    });
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    protected function fetchQueuedItemIds(): array
    {
        return OrderItem::query()
            ->where('status', 'sent')
            ->where('kitchen_status', 'queued')
            ->where('kitchen_status', '!=', 'none')
            ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
            ->whereHas('order', function (Builder $q): void {
                $q->where('status', 'open')
                    ->orWhere(function (Builder $pq): void {
                        $pq->where('status', 'paid')
                            ->where('paid_at', '>=', now()->subHours(2));
                    });
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function render()
    {
        $currentQueuedItemIds = $this->fetchQueuedItemIds();
        $currentActiveItemIds = $this->fetchActiveItemIds();

        // Detectar ítems nuevos en estado 'queued' durante el polling para disparar alerta sonora
        $newItems = array_diff($currentQueuedItemIds, $this->knownItemIds);
        if (! empty($newItems)) {
            $this->dispatch('pos-sound', type: 'newOrder');
        }
        $this->knownItemIds = $currentActiveItemIds;

        // Comandas activas (con al menos 1 ítem sent en queued/preparing que requiera cocina)
        $activeOrders = $this->eligibleOrdersQuery()
            ->whereHas('items', function (Builder $q): void {
                $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing'])
                    ->where('kitchen_status', '!=', 'none')
                    ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true));
            })
            ->with([
                'items' => function ($q): void {
                    $q->where('status', 'sent')
                        ->whereIn('kitchen_status', ['queued', 'preparing'])
                        ->where('kitchen_status', '!=', 'none')
                        ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
                        ->with([
                            'product',
                            'modifiers.originalIngredient',
                            'modifiers.replacementIngredient',
                        ])
                        ->orderBy('sent_to_kitchen_at')
                        ->orderBy('id');
                },
            ])
            ->get()
            ->map(function (Order $order): array {
                $oldestSentAt = $order->items
                    ->map(fn (OrderItem $i) => $i->sent_to_kitchen_at ?? $i->created_at)
                    ->filter()
                    ->sort()
                    ->first() ?? $order->created_at;

                $minutes = max(0, (int) $oldestSentAt->diffInMinutes(now()));

                $urgency = match (true) {
                    $minutes > 15 => 'critical',
                    $minutes >= 8 => 'warning',
                    default => 'ok',
                };

                return [
                    'order' => $order,
                    'oldest_sent_at' => $oldestSentAt,
                    'minutes' => $minutes,
                    'urgency' => $urgency,
                ];
            })
            ->sortBy('oldest_sent_at')
            ->values();

        // Últimas 10 comandas completadas recientemente (sin ítems pendientes en cocina)
        /** @var Collection<int, Order> $completedOrders */
        $completedOrders = Order::query()
            ->whereHas('items', function (Builder $q): void {
                $q->where('status', 'sent')
                    ->where('kitchen_status', 'ready')
                    ->where('kitchen_status', '!=', 'none')
                    ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true));
            })
            ->whereDoesntHave('items', function (Builder $q): void {
                $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing'])
                    ->where('kitchen_status', '!=', 'none')
                    ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true));
            })
            ->with([
                'items' => function ($q): void {
                    $q->where('status', 'sent')
                        ->where('kitchen_status', 'ready')
                        ->where('kitchen_status', '!=', 'none')
                        ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
                        ->with([
                            'product',
                            'modifiers.originalIngredient',
                            'modifiers.replacementIngredient',
                        ])
                        ->orderByDesc('kitchen_ready_at');
                },
            ])
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->sortByDesc(function (Order $order) {
                return $order->items->max('kitchen_ready_at') ?? $order->updated_at;
            })
            ->values();

        return view('livewire.kitchen-display', [
            'activeOrders' => $activeOrders,
            'completedOrders' => $completedOrders,
        ]);
    }
}
