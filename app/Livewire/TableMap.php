<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Mesas y Pedidos')]
class TableMap extends Component
{
    public bool $showTakeawayModal = false;

    public string $takeawayCustomerName = '';

    public ?string $alertMessage = null;

    // Confirmación intencional al abrir mesa libre
    public ?int $confirmingTableNumber = null;

    // Modal de inspección y liberación para mesas con cuenta pagada (table_released_at = null)
    public ?int $inspectingPaidOrderId = null;

    /** @var array<int, int> Registro de ítems ya listos al cargar para sonar solo cuando aparezcan nuevos */
    public array $knownReadyItemIds = [];

    public function mount(): void
    {
        if (session()->has('pos_alert')) {
            $this->alertMessage = (string) session('pos_alert');
        }

        $this->knownReadyItemIds = $this->fetchReadyItemIds();
    }

    /**
     * @return array<int, int>
     */
    protected function fetchReadyItemIds(): array
    {
        return OrderItem::query()
            ->where('status', 'sent')
            ->where('kitchen_status', 'ready')
            ->whereHas('product', fn ($pq) => $pq->where('requires_kitchen', true))
            ->whereHas('order', function ($q): void {
                $q->where(function ($oq): void {
                    $oq->where('status', 'open')
                        ->orWhere(function ($pq): void {
                            $pq->where('status', 'paid')
                                ->whereNull('table_released_at');
                        });
                })->whereDoesntHave('items', function ($iq): void {
                    $iq->where('status', 'sent')
                        ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
                        ->whereHas('product', fn ($pq) => $pq->where('requires_kitchen', true));
                });
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function promptOpenTable(int $tableNumber): void
    {
        $this->confirmingTableNumber = $tableNumber;
    }

    public function cancelOpenTable(): void
    {
        $this->confirmingTableNumber = null;
    }

    public function confirmOpenTable()
    {
        if (! $this->confirmingTableNumber) {
            return null;
        }

        $number = $this->confirmingTableNumber;
        $this->confirmingTableNumber = null;

        return $this->openTable($number);
    }

    public function openTable(int $tableNumber)
    {
        $tableName = "Mesa {$tableNumber}";
        $currentUserId = Auth::id();

        $order = Order::query()
            ->with('lockedBy')
            ->where('table_name', $tableName)
            ->where('status', 'open')
            ->latest('id')
            ->first();

        if ($order && $order->isLockedFor($currentUserId)) {
            $editor = $order->lockedBy?->name ?? 'otro usuario';
            $this->alertMessage = "{$tableName} está siendo editada por {$editor}.";

            return null;
        }

        if (! $order) {
            $order = Order::create([
                'table_name' => $tableName,
                'status' => 'open',
                'subtotal' => 0,
                'total' => 0,
                'user_id' => $currentUserId,
            ]);
        }

        if ($currentUserId && ! $order->acquireLock($currentUserId)) {
            $editor = $order->lockedBy?->name ?? 'otro usuario';
            $this->alertMessage = "{$tableName} está siendo editada por {$editor}.";

            return null;
        }

        return $this->redirectRoute('pos.terminal', ['order' => $order->id], navigate: true);
    }

    public function openTakeawayModal(): void
    {
        $this->takeawayCustomerName = '';
        $this->showTakeawayModal = true;
    }

    public function closeTakeawayModal(): void
    {
        $this->showTakeawayModal = false;
    }

    public function createTakeawayOrder()
    {
        $currentUserId = Auth::id();
        $customer = trim($this->takeawayCustomerName);

        if ($customer !== '') {
            $tableName = "Para Llevar - {$customer}";
        } else {
            $openTakeaways = Order::query()
                ->where('table_name', 'like', 'Para Llevar%')
                ->where('status', 'open')
                ->count();

            $suffix = $openTakeaways + 1;
            $tableName = "Para Llevar #{$suffix}";
        }

        $order = Order::create([
            'table_name' => $tableName,
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $currentUserId,
        ]);

        if ($currentUserId) {
            $order->acquireLock($currentUserId);
        }

        $this->showTakeawayModal = false;

        return $this->redirectRoute('pos.terminal', ['order' => $order->id], navigate: true);
    }

    public function openExistingOrder(int $orderId)
    {
        $currentUserId = Auth::id();
        $order = Order::query()->with('lockedBy')->findOrFail($orderId);

        if ($order->status === 'open' && $order->isLockedFor($currentUserId)) {
            $editor = $order->lockedBy?->name ?? 'otro usuario';
            $this->alertMessage = "{$order->table_name} está siendo editada por {$editor}.";

            return null;
        }

        if ($order->status === 'open' && $currentUserId && ! $order->acquireLock($currentUserId)) {
            $editor = $order->lockedBy?->name ?? 'otro usuario';
            $this->alertMessage = "{$order->table_name} está siendo editada por {$editor}.";

            return null;
        }

        return $this->redirectRoute('pos.terminal', ['order' => $order->id], navigate: true);
    }

    public function forceUnlock(int $orderId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $order = Order::find($orderId);
        if (! $order) {
            return;
        }

        $order->releaseLock();
        $this->alertMessage = "Bloqueo liberado en {$order->table_name}. Ya puedes entrar.";
    }

    public function openPaidTableModal(int $orderId): void
    {
        $this->inspectingPaidOrderId = $orderId;
    }

    public function closePaidTableModal(): void
    {
        $this->inspectingPaidOrderId = null;
    }

    /**
     * Marca como entregado ('delivered') un ítem directo ('none') o de cocina listo ('ready')
     * en una orden abierta o pagada sin liberar. Permitido para admin, cajero y mesero.
     */
    public function markItemDelivered(int $orderItemId): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        $item = OrderItem::query()
            ->with(['product', 'order'])
            ->whereKey($orderItemId)
            ->whereIn('status', ['pending', 'sent'])
            ->first();

        if (! $item || ! $item->order) {
            return;
        }

        $isEligibleOrder = $item->order->status === 'open'
            || ($item->order->status === 'paid' && $item->order->table_released_at === null);

        if (! $isEligibleOrder) {
            return;
        }

        $isDirect = ! (bool) ($item->product?->requires_kitchen ?? true);
        $canDeliver = ($isDirect && $item->kitchen_status === 'none')
            || (! $isDirect && $item->status === 'sent' && $item->kitchen_status === 'ready');

        if (! $canDeliver) {
            return;
        }

        $item->forceFill(['kitchen_status' => 'delivered'])->save();
    }

    /**
     * Alterna entre entregado ('delivered') y su estado entregable anterior ('none' o 'ready').
     */
    public function toggleItemDelivered(int $orderItemId): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        $item = OrderItem::query()
            ->with(['product', 'order'])
            ->whereKey($orderItemId)
            ->whereIn('status', ['pending', 'sent'])
            ->first();

        if (! $item || ! $item->order) {
            return;
        }

        $isEligibleOrder = $item->order->status === 'open'
            || ($item->order->status === 'paid' && $item->order->table_released_at === null);

        if (! $isEligibleOrder) {
            return;
        }

        if ($item->kitchen_status === 'delivered') {
            $isDirect = ! (bool) ($item->product?->requires_kitchen ?? true);
            $item->forceFill(['kitchen_status' => $isDirect ? 'none' : 'ready'])->save();

            return;
        }

        $this->markItemDelivered($orderItemId);
    }

    /**
     * Marca todos los ítems entregables de una orden como 'delivered' en 1 clic.
     */
    public function markAllDeliverableAsDelivered(int $orderId): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        $order = Order::query()
            ->whereKey($orderId)
            ->where(function ($q): void {
                $q->where('status', 'open')
                    ->orWhere(function ($pq): void {
                        $pq->where('status', 'paid')->whereNull('table_released_at');
                    });
            })
            ->with(['items' => fn ($q) => $q->whereIn('status', ['pending', 'sent'])->with('product')])
            ->first();

        if (! $order) {
            return;
        }

        foreach ($order->items as $item) {
            $isDirect = ! (bool) ($item->product?->requires_kitchen ?? true);
            $canDeliver = ($isDirect && $item->kitchen_status === 'none')
                || (! $isDirect && $item->status === 'sent' && $item->kitchen_status === 'ready');

            if ($canDeliver) {
                $item->forceFill(['kitchen_status' => 'delivered'])->save();
            }
        }
    }

    public function releasePaidTable(int $orderId): void
    {
        $order = Order::query()
            ->where('id', $orderId)
            ->where('status', 'paid')
            ->whereNull('table_released_at')
            ->first();

        if (! $order) {
            $this->inspectingPaidOrderId = null;

            return;
        }

        $order->forceFill([
            'table_released_at' => now(),
        ])->save();

        $this->inspectingPaidOrderId = null;
        $this->alertMessage = "{$order->table_name} liberada correctamente.";
    }

    public function openNewOrderFromPaidTable(int $orderId)
    {
        $paidOrder = Order::query()
            ->where('id', $orderId)
            ->where('status', 'paid')
            ->whereNull('table_released_at')
            ->first();

        $this->inspectingPaidOrderId = null;

        if (! $paidOrder) {
            return null;
        }

        $tableName = $paidOrder->table_name;

        $paidOrder->forceFill([
            'table_released_at' => now(),
        ])->save();

        $currentUserId = Auth::id();
        $newOrder = Order::create([
            'table_name' => $tableName,
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $currentUserId,
        ]);

        if ($currentUserId) {
            $newOrder->acquireLock($currentUserId);
        }

        return $this->redirectRoute('pos.terminal', ['order' => $newOrder->id], navigate: true);
    }

    public function render()
    {
        // Red de seguridad anti-mesas fantasma: limpiar órdenes abiertas sin ítems activos y bloqueo expirado (>3 min)
        $expirationThreshold = now()->subMinutes(Order::LOCK_TTL_MINUTES);
        $staleOrders = Order::query()
            ->select(['id', 'status', 'locked_at', 'created_at'])
            ->where('status', 'open')
            ->whereDoesntHave('items', fn ($q) => $q->whereIn('status', ['pending', 'sent']))
            ->where(function ($q) use ($expirationThreshold): void {
                $q->where('locked_at', '<=', $expirationThreshold)
                    ->orWhere(function ($q2) use ($expirationThreshold): void {
                        $q2->whereNull('locked_at')->where('created_at', '<=', $expirationThreshold);
                    });
            })
            ->withCount('items')
            ->get();

        foreach ($staleOrders as $staleOrder) {
            if ($staleOrder->items_count === 0) {
                $staleOrder->delete();
            } else {
                $staleOrder->forceFill([
                    'status' => 'cancelled',
                    'subtotal' => 0,
                    'total' => 0,
                    'locked_by_user_id' => null,
                    'locked_at' => null,
                ])->save();
            }
        }

        $serverNow = now();
        $settings = BusinessSetting::current();
        $currentUserId = Auth::id();
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        $isAdmin = $currentUser?->isAdmin() ?? false;
        $canCharge = $currentUser?->canCharge() ?? false;

        // Mostrar como ocupadas únicamente órdenes abiertas con ítems activos o editándose activamente dentro del TTL
        $openOrders = Order::query()
            ->where('status', 'open')
            ->where(function ($q) use ($expirationThreshold): void {
                $q->whereHas('items', fn ($iq) => $iq->whereIn('status', ['pending', 'sent']))
                    ->orWhere('locked_at', '>', $expirationThreshold);
            })
            ->with([
                'lockedBy',
                'items' => fn ($q) => $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing', 'plated', 'ready'])
                    ->where('kitchen_status', '!=', 'none')
                    ->select('id', 'order_id', 'product_id', 'status', 'kitchen_status', 'sent_to_kitchen_at', 'created_at')
                    ->with('product:id,requires_kitchen'),
            ])
            ->withSum([
                'items as active_items_qty' => fn ($q) => $q->whereNotIn('status', ['cancelled_restocked', 'cancelled_wasted']),
            ], 'quantity')
            ->withCount([
                'items as active_items_count' => fn ($q) => $q->whereIn('status', ['pending', 'sent']),
                'items as pending_items_count' => fn ($q) => $q->where('status', 'pending')
                    ->whereHas('product', fn ($pq) => $pq->where('requires_kitchen', true)),
                'items as sent_items_count' => fn ($q) => $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
                    ->whereHas('product', fn ($pq) => $pq->where('requires_kitchen', true)),
                'items as deliverable_items_count' => fn ($q) => $q->whereIn('status', ['pending', 'sent'])
                    ->where(function ($dq): void {
                        $dq->where(function ($directQ): void {
                            $directQ->where('kitchen_status', 'none')
                                ->whereHas('product', fn ($pq) => $pq->where('requires_kitchen', false));
                        })->orWhere(function ($readyQ): void {
                            $readyQ->where('status', 'sent')->where('kitchen_status', 'ready');
                        });
                    }),
                'items as delivered_items_count' => fn ($q) => $q->whereIn('status', ['pending', 'sent'])
                    ->where('kitchen_status', 'delivered'),
            ])
            ->get();

        $openOrdersByTable = $openOrders->keyBy('table_name');

        // Mesas ya pagadas donde el cliente sigue esperando o comiendo (table_released_at = null)
        $paidUnreleasedOrders = Order::query()
            ->where('status', 'paid')
            ->whereNull('table_released_at')
            ->where('table_name', 'not like', 'Para Llevar%')
            ->with([
                'items' => fn ($q) => $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing', 'plated', 'ready'])
                    ->where('kitchen_status', '!=', 'none')
                    ->select('id', 'order_id', 'product_id', 'status', 'kitchen_status', 'sent_to_kitchen_at', 'created_at')
                    ->with('product:id,requires_kitchen'),
            ])
            ->withSum([
                'items as active_items_qty' => fn ($q) => $q->whereNotIn('status', ['cancelled_restocked', 'cancelled_wasted']),
            ], 'quantity')
            ->withCount([
                'items as active_items_count' => fn ($q) => $q->whereIn('status', ['pending', 'sent']),
                'items as kitchen_pending_count' => fn ($q) => $q->where('status', 'sent')
                    ->whereIn('kitchen_status', ['queued', 'preparing', 'plated'])
                    ->whereHas('product', fn ($pq) => $pq->where('requires_kitchen', true)),
                'items as kitchen_ready_count' => fn ($q) => $q->where('status', 'sent')->where('kitchen_status', 'ready'),
                'items as deliverable_items_count' => fn ($q) => $q->whereIn('status', ['pending', 'sent'])
                    ->where(function ($dq): void {
                        $dq->where(function ($directQ): void {
                            $directQ->where('kitchen_status', 'none')
                                ->whereHas('product', fn ($pq) => $pq->where('requires_kitchen', false));
                        })->orWhere(function ($readyQ): void {
                            $readyQ->where('status', 'sent')->where('kitchen_status', 'ready');
                        });
                    }),
                'items as delivered_items_count' => fn ($q) => $q->whereIn('status', ['pending', 'sent'])
                    ->where('kitchen_status', 'delivered'),
            ])
            ->latest('id')
            ->get()
            ->unique('table_name')
            ->keyBy('table_name');

        // Derivar ítems 'ready' en memoria desde las órdenes ya cargadas (evita subquery extra en cada poll)
        $currentReadyItemIds = $openOrders
            ->concat($paidUnreleasedOrders->values())
            ->flatMap(function (Order $order) {
                $kitchenItems = $order->items->filter(fn (OrderItem $i): bool => (bool) ($i->product?->requires_kitchen ?? true));
                $hasUnfinishedKitchen = $kitchenItems->contains(
                    fn (OrderItem $i): bool => in_array($i->kitchen_status, ['queued', 'preparing', 'plated'], true)
                );

                if ($hasUnfinishedKitchen) {
                    return collect();
                }

                return $kitchenItems
                    ->where('kitchen_status', 'ready')
                    ->pluck('id');
            })
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (! empty(array_diff($currentReadyItemIds, $this->knownReadyItemIds))) {
            $this->dispatch('pos-sound', type: 'orderReady');
        }
        $this->knownReadyItemIds = $currentReadyItemIds;

        $tables = collect(range(1, $settings->total_tables))->map(function (int $number) use ($openOrdersByTable, $paidUnreleasedOrders, $currentUserId, $serverNow) {
            $name = "Mesa {$number}";
            /** @var Order|null $openOrder */
            $openOrder = $openOrdersByTable->get($name);
            /** @var Order|null $paidOrder */
            $paidOrder = $openOrder ? null : $paidUnreleasedOrders->get($name);

            if ($openOrder) {
                $isLocked = $openOrder->isLockedFor($currentUserId);
                $pendingCount = (int) ($openOrder->pending_items_count ?? 0);
                $sentCount = (int) ($openOrder->sent_items_count ?? 0);
                $deliverableCount = (int) ($openOrder->deliverable_items_count ?? 0);
                $deliveredCount = (int) ($openOrder->delivered_items_count ?? 0);
                $activeCount = (int) ($openOrder->active_items_count ?? 0);
                $allDelivered = $activeCount > 0 && $deliveredCount >= $activeCount && $pendingCount === 0 && $sentCount === 0 && $deliverableCount === 0;
                $elapsedSeconds = $openOrder->kitchenElapsedSeconds($serverNow);
                $kitchenItems = $openOrder->items->filter(fn (OrderItem $i): bool => (bool) ($i->product?->requires_kitchen ?? true));
                $kitchenTotal = $kitchenItems->count();
                $kitchenPlatedOrReady = $kitchenItems->whereIn('kitchen_status', ['plated', 'ready'])->count();
                $isPreparing = $kitchenItems->contains(fn (OrderItem $i): bool => in_array($i->kitchen_status, ['preparing', 'plated'], true));

                return [
                    'number' => $number,
                    'name' => $name,
                    'state' => 'open',
                    'occupied' => true,
                    'order' => $openOrder,
                    'is_locked' => $isLocked,
                    'locked_by_name' => $isLocked ? ($openOrder->lockedBy?->name ?? 'Otro usuario') : null,
                    'elapsed_seconds' => $elapsedSeconds,
                    'minutes_open' => intdiv($elapsedSeconds, 60),
                    'pending_count' => $pendingCount,
                    'sent_count' => $sentCount,
                    'deliverable_count' => $deliverableCount,
                    'all_delivered' => $allDelivered,
                    'kitchen_total' => $kitchenTotal,
                    'kitchen_ready_progress' => $kitchenPlatedOrReady,
                    'kitchen_is_preparing' => $isPreparing,
                    'item_status' => $deliverableCount > 0
                        ? 'deliverable'
                        : ($pendingCount > 0
                            ? 'pending'
                            : ($sentCount > 0
                                ? 'kitchen'
                                : ($allDelivered ? 'delivered' : 'empty'))),
                    'kitchen_pending_count' => $sentCount,
                    'time_ago' => $openOrder->kitchenReferenceTimestamp()->locale('es')->diffForHumans(),
                ];
            }

            if ($paidOrder) {
                $kitchenPendingCount = (int) ($paidOrder->kitchen_pending_count ?? 0);
                $deliverableCount = (int) ($paidOrder->deliverable_items_count ?? 0);
                $deliveredCount = (int) ($paidOrder->delivered_items_count ?? 0);
                $activeCount = (int) ($paidOrder->active_items_count ?? 0);
                $allDelivered = $activeCount > 0 && $deliveredCount >= $activeCount && $kitchenPendingCount === 0 && $deliverableCount === 0;
                $referenceTime = $kitchenPendingCount > 0
                    ? $paidOrder->kitchenReferenceTimestamp()
                    : ($paidOrder->paid_at ?? $paidOrder->updated_at ?? $paidOrder->created_at ?? $serverNow);
                $elapsedSeconds = $kitchenPendingCount > 0
                    ? $paidOrder->kitchenElapsedSeconds($serverNow)
                    : max(0, (int) floor($referenceTime->diffInSeconds($serverNow, false)));
                $kitchenItems = $paidOrder->items->filter(fn (OrderItem $i): bool => (bool) ($i->product?->requires_kitchen ?? true));
                $kitchenTotal = $kitchenItems->count();
                $kitchenPlatedOrReady = $kitchenItems->whereIn('kitchen_status', ['plated', 'ready'])->count();
                $isPreparing = $kitchenItems->contains(fn (OrderItem $i): bool => in_array($i->kitchen_status, ['preparing', 'plated'], true));

                return [
                    'number' => $number,
                    'name' => $name,
                    'state' => 'paid',
                    'occupied' => true,
                    'order' => $paidOrder,
                    'is_locked' => false,
                    'locked_by_name' => null,
                    'elapsed_seconds' => $elapsedSeconds,
                    'minutes_open' => intdiv($elapsedSeconds, 60),
                    'pending_count' => 0,
                    'sent_count' => 0,
                    'deliverable_count' => $deliverableCount,
                    'all_delivered' => $allDelivered,
                    'kitchen_total' => $kitchenTotal,
                    'kitchen_ready_progress' => $kitchenPlatedOrReady,
                    'kitchen_is_preparing' => $isPreparing,
                    'item_status' => $deliverableCount > 0
                        ? 'deliverable'
                        : ($kitchenPendingCount > 0
                            ? 'kitchen'
                            : ($allDelivered ? 'delivered' : 'served')),
                    'kitchen_pending_count' => $kitchenPendingCount,
                    'time_ago' => $referenceTime->locale('es')->diffForHumans(),
                ];
            }

            return [
                'number' => $number,
                'name' => $name,
                'state' => 'free',
                'occupied' => false,
                'order' => null,
                'is_locked' => false,
                'locked_by_name' => null,
                'elapsed_seconds' => 0,
                'minutes_open' => 0,
                'pending_count' => 0,
                'sent_count' => 0,
                'deliverable_count' => 0,
                'all_delivered' => false,
                'kitchen_total' => 0,
                'kitchen_ready_progress' => 0,
                'kitchen_is_preparing' => false,
                'item_status' => 'empty',
                'kitchen_pending_count' => 0,
                'time_ago' => null,
            ];
        });

        $inspectingPaidOrder = $this->inspectingPaidOrderId
            ? Order::query()
                ->where('id', $this->inspectingPaidOrderId)
                ->where('status', 'paid')
                ->whereNull('table_released_at')
                ->with([
                    'items' => fn ($q) => $q
                        ->whereNotIn('status', ['cancelled_restocked', 'cancelled_wasted'])
                        ->with('product.category'),
                ])
                ->first()
            : null;

        $splitOrders = $openOrders
            ->filter(fn (Order $order) => $order->isSplitSubAccount())
            ->map(function (Order $order) use ($currentUserId, $serverNow) {
                $isLocked = $order->isLockedFor($currentUserId);
                $pendingCount = (int) ($order->pending_items_count ?? 0);
                $sentCount = (int) ($order->sent_items_count ?? 0);
                $elapsedSeconds = $order->kitchenElapsedSeconds($serverNow);

                return [
                    'order' => $order,
                    'is_locked' => $isLocked,
                    'locked_by_name' => $isLocked ? ($order->lockedBy?->name ?? 'Otro usuario') : null,
                    'elapsed_seconds' => $elapsedSeconds,
                    'minutes_open' => intdiv($elapsedSeconds, 60),
                    'pending_count' => $pendingCount,
                    'sent_count' => $sentCount,
                    'item_status' => $pendingCount > 0 ? 'pending' : ($sentCount > 0 ? 'kitchen' : 'empty'),
                ];
            })
            ->values();

        $takeawayOrders = $openOrders
            ->filter(fn (Order $order) => str_starts_with($order->table_name, 'Para Llevar') && ! $order->isSplitSubAccount())
            ->map(function (Order $order) use ($currentUserId, $serverNow) {
                $isLocked = $order->isLockedFor($currentUserId);
                $pendingCount = (int) ($order->pending_items_count ?? 0);
                $sentCount = (int) ($order->sent_items_count ?? 0);
                $deliverableCount = (int) ($order->deliverable_items_count ?? 0);
                $deliveredCount = (int) ($order->delivered_items_count ?? 0);
                $activeCount = (int) ($order->active_items_count ?? 0);
                $allDelivered = $activeCount > 0 && $deliveredCount >= $activeCount && $pendingCount === 0 && $sentCount === 0 && $deliverableCount === 0;
                $elapsedSeconds = $order->kitchenElapsedSeconds($serverNow);

                return [
                    'order' => $order,
                    'is_locked' => $isLocked,
                    'locked_by_name' => $isLocked ? ($order->lockedBy?->name ?? 'Otro usuario') : null,
                    'elapsed_seconds' => $elapsedSeconds,
                    'minutes_open' => intdiv($elapsedSeconds, 60),
                    'pending_count' => $pendingCount,
                    'sent_count' => $sentCount,
                    'deliverable_count' => $deliverableCount,
                    'all_delivered' => $allDelivered,
                    'item_status' => $deliverableCount > 0
                        ? 'deliverable'
                        : ($pendingCount > 0
                            ? 'pending'
                            : ($sentCount > 0
                                ? 'kitchen'
                                : ($allDelivered ? 'delivered' : 'empty'))),
                ];
            })
            ->values();

        $occupiedCount = $tables->where('occupied', true)->count();

        return view('livewire.table-map', [
            'settings' => $settings,
            'tables' => $tables,
            'splitOrders' => $splitOrders,
            'takeawayOrders' => $takeawayOrders,
            'inspectingPaidOrder' => $inspectingPaidOrder,
            'occupiedCount' => $occupiedCount,
            'freeCount' => max(0, (int) $settings->total_tables - $occupiedCount),
            'activeSalonTotal' => (float) $openOrders->sum('total'),
            'activeOrdersCount' => $openOrders->count(),
            'isAdmin' => $isAdmin,
            'canCharge' => $canCharge,
        ]);
    }
}
