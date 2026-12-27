<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\Order;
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

    public function mount(): void
    {
        if (session()->has('pos_alert')) {
            $this->alertMessage = (string) session('pos_alert');
        }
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
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser || ! $currentUser->isAdmin()) {
            $this->alertMessage = 'Solo el Cajero Admin puede forzar el desbloqueo de una mesa.';

            return;
        }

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
            ->with('lockedBy')
            ->withSum([
                'items as active_items_qty' => fn ($q) => $q->whereNotIn('status', ['cancelled_restocked', 'cancelled_wasted']),
            ], 'quantity')
            ->withCount([
                'items as pending_items_count' => fn ($q) => $q->where('status', 'pending'),
                'items as sent_items_count' => fn ($q) => $q->where('status', 'sent'),
            ])
            ->get();

        $openOrdersByTable = $openOrders->keyBy('table_name');

        // Mesas ya pagadas donde el cliente sigue esperando o comiendo (table_released_at = null)
        $paidUnreleasedOrders = Order::query()
            ->where('status', 'paid')
            ->whereNull('table_released_at')
            ->where('table_name', 'not like', 'Para Llevar%')
            ->withSum([
                'items as active_items_qty' => fn ($q) => $q->whereNotIn('status', ['cancelled_restocked', 'cancelled_wasted']),
            ], 'quantity')
            ->withCount([
                'items as kitchen_pending_count' => fn ($q) => $q->where('status', 'sent')->whereIn('kitchen_status', ['queued', 'preparing']),
                'items as kitchen_ready_count' => fn ($q) => $q->where('status', 'sent')->where('kitchen_status', 'ready'),
            ])
            ->latest('id')
            ->get()
            ->unique('table_name')
            ->keyBy('table_name');

        $tables = collect(range(1, $settings->total_tables))->map(function (int $number) use ($openOrdersByTable, $paidUnreleasedOrders, $currentUserId) {
            $name = "Mesa {$number}";
            /** @var Order|null $openOrder */
            $openOrder = $openOrdersByTable->get($name);
            /** @var Order|null $paidOrder */
            $paidOrder = $openOrder ? null : $paidUnreleasedOrders->get($name);

            if ($openOrder) {
                $isLocked = $openOrder->isLockedFor($currentUserId);
                $pendingCount = (int) ($openOrder->pending_items_count ?? 0);
                $sentCount = (int) ($openOrder->sent_items_count ?? 0);

                return [
                    'number' => $number,
                    'name' => $name,
                    'state' => 'open',
                    'occupied' => true,
                    'order' => $openOrder,
                    'is_locked' => $isLocked,
                    'locked_by_name' => $isLocked ? ($openOrder->lockedBy?->name ?? 'Otro usuario') : null,
                    'minutes_open' => max(0, (int) $openOrder->created_at->diffInMinutes(now())),
                    'pending_count' => $pendingCount,
                    'sent_count' => $sentCount,
                    'item_status' => $pendingCount > 0 ? 'pending' : ($sentCount > 0 ? 'kitchen' : 'empty'),
                    'kitchen_pending_count' => 0,
                    'time_ago' => $openOrder->created_at->locale('es')->diffForHumans(),
                ];
            }

            if ($paidOrder) {
                $kitchenPendingCount = (int) ($paidOrder->kitchen_pending_count ?? 0);
                $paidSince = $paidOrder->paid_at ?? $paidOrder->updated_at ?? $paidOrder->created_at;

                return [
                    'number' => $number,
                    'name' => $name,
                    'state' => 'paid',
                    'occupied' => true,
                    'order' => $paidOrder,
                    'is_locked' => false,
                    'locked_by_name' => null,
                    'minutes_open' => $paidSince ? max(0, (int) $paidSince->diffInMinutes(now())) : 0,
                    'pending_count' => 0,
                    'sent_count' => 0,
                    'item_status' => $kitchenPendingCount > 0 ? 'kitchen' : 'served',
                    'kitchen_pending_count' => $kitchenPendingCount,
                    'time_ago' => $paidSince ? $paidSince->locale('es')->diffForHumans() : null,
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
                'minutes_open' => 0,
                'pending_count' => 0,
                'sent_count' => 0,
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
            ->map(function (Order $order) use ($currentUserId) {
                $isLocked = $order->isLockedFor($currentUserId);
                $pendingCount = (int) ($order->pending_items_count ?? 0);
                $sentCount = (int) ($order->sent_items_count ?? 0);

                return [
                    'order' => $order,
                    'is_locked' => $isLocked,
                    'locked_by_name' => $isLocked ? ($order->lockedBy?->name ?? 'Otro usuario') : null,
                    'minutes_open' => max(0, (int) $order->created_at->diffInMinutes(now())),
                    'pending_count' => $pendingCount,
                    'sent_count' => $sentCount,
                    'item_status' => $pendingCount > 0 ? 'pending' : ($sentCount > 0 ? 'kitchen' : 'empty'),
                ];
            })
            ->values();

        $takeawayOrders = $openOrders
            ->filter(fn (Order $order) => str_starts_with($order->table_name, 'Para Llevar') && ! $order->isSplitSubAccount())
            ->map(function (Order $order) use ($currentUserId) {
                $isLocked = $order->isLockedFor($currentUserId);
                $pendingCount = (int) ($order->pending_items_count ?? 0);
                $sentCount = (int) ($order->sent_items_count ?? 0);

                return [
                    'order' => $order,
                    'is_locked' => $isLocked,
                    'locked_by_name' => $isLocked ? ($order->lockedBy?->name ?? 'Otro usuario') : null,
                    'minutes_open' => max(0, (int) $order->created_at->diffInMinutes(now())),
                    'pending_count' => $pendingCount,
                    'sent_count' => $sentCount,
                    'item_status' => $pendingCount > 0 ? 'pending' : ($sentCount > 0 ? 'kitchen' : 'empty'),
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
