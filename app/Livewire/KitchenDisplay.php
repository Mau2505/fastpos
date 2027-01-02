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

    /** @var array<int, int> */
    public array $flashOrderIds = [];

    public ?string $feedbackMessage = null;

    protected function ensureKitchenAccess(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['cocina', 'admin'], true), 403);
    }

    public function mount(): void
    {
        $this->ensureKitchenAccess();
        $this->knownItemIds = $this->fetchActiveItemIds();
    }

    public function setViewMode(string $mode): void
    {
        $this->ensureKitchenAccess();
        $this->viewMode = in_array($mode, ['active', 'completed'], true) ? $mode : 'active';
    }

    /**
     * Alterna el estado individual de un platillo entre 'queued' y 'preparing'.
     */
    public function toggleItemStatus(int $itemId): void
    {
        $this->ensureKitchenAccess();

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
     * Marca/desmarca un platillo individual como emplatado ('plated') para control interno en cocina.
     * REGLA CRÍTICA: NUNCA cierra automáticamente la orden ni dispara notificación al mesero,
     * incluso al llegar a 100% (ej. 3 de 3 listos). La confirmación final ocurre solo con markOrderReady().
     */
    public function markItemReady(int $itemId): void
    {
        $this->ensureKitchenAccess();

        $item = OrderItem::query()
            ->whereKey($itemId)
            ->where('status', 'sent')
            ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
            ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
            ->first();

        if (! $item) {
            return;
        }

        if ($item->kitchen_status === 'plated') {
            $item->forceFill([
                'kitchen_status' => 'preparing',
            ])->save();
        } else {
            $item->forceFill([
                'kitchen_status' => 'plated',
            ])->save();
        }

        $this->dispatch('kitchen-updated');
    }

    /**
     * Marca todos los ítems en cola ('queued') de una comanda como 'preparing'
     * y notifica a Meseros/Caja que cocina inició preparación.
     */
    public function startPreparingOrder(int $orderId): void
    {
        $this->ensureKitchenAccess();

        $updated = OrderItem::query()
            ->where('order_id', $orderId)
            ->where('status', 'sent')
            ->where('kitchen_status', 'queued')
            ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
            ->update([
                'kitchen_status' => 'preparing',
            ]);

        if ($updated > 0) {
            $tableName = Order::query()->whereKey($orderId)->value('table_name') ?? "Orden #{$orderId}";
            PosNotification::record(
                'order_preparing',
                'Cocina inició preparación',
                "{$tableName} • Orden #{$orderId} ya está en la plancha.",
                Auth::id()
            );

            $this->dispatch('kitchen-updated');
        }
    }

    /**
     * Marca todos los platillos activos de una comanda como listos ('ready')
     * y dispara la notificación de orden completa lista al mesero/caja.
     */
    public function markOrderReady(int $orderId): void
    {
        $this->ensureKitchenAccess();

        $updated = OrderItem::query()
            ->where('order_id', $orderId)
            ->where('status', 'sent')
            ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
            ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
            ->update([
                'kitchen_status' => 'ready',
                'kitchen_ready_at' => now(),
            ]);

        if ($updated > 0) {
            $this->recordOrderCompleteNotification($orderId);
            $this->feedbackMessage = "Comanda #{$orderId} marcada como lista y avisada al salón.";
            $this->dispatch('kitchen-updated');
        }
    }

    /**
     * Registra la notificación oficial de orden 100% lista en PosNotification.
     */
    protected function recordOrderCompleteNotification(int $orderId): void
    {
        $tableName = Order::query()->whereKey($orderId)->value('table_name') ?? "Orden #{$orderId}";
        $totalKitchenItems = OrderItem::query()
            ->where('order_id', $orderId)
            ->where('status', 'sent')
            ->whereIn('kitchen_status', ['ready', 'delivered'])
            ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true))
            ->count();

        $totalLabel = max(1, $totalKitchenItems);

        PosNotification::record(
            'order_ready',
            '¡Orden completa lista!',
            "{$tableName} • Orden #{$orderId} — Todos los platillos ({$totalLabel}/{$totalLabel}) listos para retirar.",
            Auth::id()
        );
    }

    /**
     * Devuelve una comanda completada recientemente a la cola activa ('queued').
     */
    public function undoOrderReady(int $orderId): void
    {
        $this->ensureKitchenAccess();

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
            ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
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
        $this->ensureKitchenAccess();

        $serverNow = now();

        // Comandas activas (1 sola consulta; de aquí mismo derivamos IDs nuevos/activos sin queries extra)
        $rawActiveOrders = $this->eligibleOrdersQuery()
            ->whereHas('items', function (Builder $q): void {
                $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
                    ->where('kitchen_status', '!=', 'none')
                    ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true));
            })
            ->with([
                'items' => function ($q): void {
                    $q->where('status', 'sent')
                        ->whereIn('kitchen_status', ['queued', 'preparing', 'plated', 'ready'])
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
            ->get();

        // Detectar ítems nuevos en estado 'queued' en memoria (0 consultas adicionales)
        $allLoadedItems = $rawActiveOrders->flatMap->items;
        $currentActiveItemIds = $allLoadedItems
            ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
        $currentQueuedItems = $allLoadedItems->where('kitchen_status', 'queued');
        $newQueuedItems = $currentQueuedItems->filter(
            fn (OrderItem $i): bool => ! in_array((int) $i->id, $this->knownItemIds, true)
        );

        if ($newQueuedItems->isNotEmpty()) {
            $this->flashOrderIds = $newQueuedItems
                ->pluck('order_id')
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            $this->dispatch('pos-sound', type: 'newOrder');
            $this->dispatch('kitchen-new-order', orderIds: $this->flashOrderIds);
        } else {
            $this->flashOrderIds = [];
        }
        $this->knownItemIds = $currentActiveItemIds;

        $activeOrders = $rawActiveOrders
            ->map(function (Order $order) use ($serverNow): array {
                $oldestSentAt = $order->kitchenReferenceTimestamp();
                $elapsedSeconds = $order->kitchenElapsedSeconds($serverNow);
                $minutes = intdiv($elapsedSeconds, 60);

                $urgency = match (true) {
                    $minutes > 15 => 'critical',
                    $minutes >= 10 => 'warning',
                    default => 'ok',
                };

                $hasQueuedItems = $order->items->contains(fn (OrderItem $i): bool => $i->kitchen_status === 'queued');
                $totalKitchenItems = $order->items->count();
                $readyKitchenItems = $order->items->whereIn('kitchen_status', ['plated', 'ready'])->count();

                return [
                    'order' => $order,
                    'oldest_sent_at' => $oldestSentAt,
                    'elapsed_seconds' => $elapsedSeconds,
                    'minutes' => $minutes,
                    'urgency' => $urgency,
                    'has_queued' => $hasQueuedItems,
                    'total_items' => $totalKitchenItems,
                    'ready_items' => $readyKitchenItems,
                    'all_plated' => $totalKitchenItems > 0 && $readyKitchenItems >= $totalKitchenItems,
                    'is_new' => in_array($order->id, $this->flashOrderIds, true),
                ];
            })
            ->sortBy('oldest_sent_at')
            ->values();

        // Solo cargar el detalle completo de "Completados recientes" cuando el usuario está viendo esa pestaña
        $completedBaseQuery = Order::query()
            ->where('updated_at', '>=', $serverNow->copy()->subHours(12))
            ->whereHas('items', function (Builder $q): void {
                $q->where('status', 'sent')
                    ->where('kitchen_status', 'ready')
                    ->where('kitchen_status', '!=', 'none')
                    ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true));
            })
            ->whereDoesntHave('items', function (Builder $q): void {
                $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
                    ->where('kitchen_status', '!=', 'none')
                    ->whereHas('product', fn (Builder $pq) => $pq->where('requires_kitchen', true));
            });

        if ($this->viewMode === 'completed') {
            /** @var Collection<int, Order> $completedOrders */
            $completedOrders = $completedBaseQuery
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

            $completedOrdersCount = $completedOrders->count();
        } else {
            $completedOrders = collect();
            $completedOrdersCount = min(10, $completedBaseQuery->count());
        }

        return view('livewire.kitchen-display', [
            'activeOrders' => $activeOrders,
            'completedOrders' => $completedOrders,
            'completedOrdersCount' => $completedOrdersCount,
            'isKitchenUser' => Auth::user()?->isKitchen() ?? false,
        ]);
    }
}
