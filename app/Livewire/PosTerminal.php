<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\PosNotification;
use App\Models\Product;
use App\Models\User;
use App\Services\CashShiftService;
use App\Services\InventoryDeductionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Terminal POS')]
class PosTerminal extends Component
{
    public Order $order;

    public ?int $selectedCategoryId = null;

    public string $productSearch = '';

    // Cajón móvil (Bottom Sheet) del ticket en pantallas < lg
    public bool $showMobileTicket = false;

    // Estado inicial calculado una sola vez en mount() para que x-data no mute al pasar de 0 a 1 ítem
    public bool $initialMobileTicketOpen = false;

    // Aviso suave en pantalla (ej. sin ítems pendientes por enviar)
    public ?string $statusNotice = null;

    // Aviso de bloqueo por falta de turno de caja abierto
    public bool $showNoShiftAlert = false;

    // Estado del modal de modificadores
    public bool $showModifierModal = false;

    public ?int $modalProductId = null;

    public int $modalQuantity = 1;

    /** @var array<int, bool> */
    public array $removedIngredientIds = [];

    /** @var array<int, int|string|null> */
    public array $swappedIngredients = [];

    /** @var array<int, int> */
    public array $extraQuantities = [];

    public string $modalNotes = '';

    // Estado del modal de cancelación de ítem (Devolución vs. Merma)
    public bool $showCancelModal = false;

    public ?int $cancelItemId = null;

    public string $cancellationReason = '';

    public string $adminAuthPin = '';

    public ?string $cancelError = null;

    // Estado del modal de anulación total de la venta (requiere siempre PIN Admin)
    public bool $showCancelOrderModal = false;

    public string $cancelOrderReason = '';

    public string $cancelOrderResolution = 'restock';

    public string $cancelOrderAdminPin = '';

    public ?string $cancelOrderError = null;

    // Mostrar/ocultar sección de ítems cancelados en el ticket
    public bool $showCancelledItems = false;

    // Estado del modal de cobro
    public bool $showCheckoutModal = false;

    public string $paymentMethod = 'Efectivo';

    public string $cashReceived = '';

    public string $mixedMethod1 = 'Efectivo';

    public string $mixedAmount1 = '';

    public string $mixedMethod2 = 'Nequi';

    public string $mixedAmount2 = '';

    // Referencias obligatorias de 6 dígitos para pagos digitales (Nequi, Daviplata, Datáfono)
    public string $paymentReference = '';

    public string $mixedReference1 = '';

    public string $mixedReference2 = '';

    public ?string $checkoutError = null;

    // Mantener mesa ocupada tras cobrar (ej. cliente pagó al pedir y sigue esperando/comiendo)
    public bool $keepTableOccupied = false;

    // Estado del modal de Cambio de Mesa (Table Transfer)
    public bool $showTransferModal = false;

    public ?string $transferError = null;

    // Estado del modal de División de Cuenta (Split Bill)
    public bool $showSplitModal = false;

    /** @var array<int, int> */
    public array $splitQuantities = [];

    public ?string $splitError = null;

    // Estado del comprobante / recibo tras cobrar
    public bool $showReceiptModal = false;

    // Estado de la Comanda Térmica de Cocina (80mm)
    public bool $showKitchenModal = false;

    /** @var array<int, int> */
    public array $kitchenItemIds = [];

    public function mount(Order $order)
    {
        $this->order = $order->load('lockedBy');
        $currentUserId = Auth::id();

        if ($this->order->status === 'open') {
            if ($this->order->isLockedFor($currentUserId)) {
                $editor = $this->order->lockedBy?->name ?? 'otro usuario';
                session()->flash('pos_alert', "{$this->order->table_name} está siendo editada por {$editor}.");

                return $this->redirectRoute('pos.tables', navigate: true);
            }

            if ($currentUserId) {
                $this->order->acquireLock($currentUserId);
            }
        }

        $firstCategory = Category::query()->where('is_active', true)->orderBy('sort_order')->first();
        $this->selectedCategoryId = $firstCategory?->id;

        $this->initialMobileTicketOpen = $this->order->items()
            ->whereIn('status', ['pending', 'sent'])
            ->exists();

        if (session()->has('pos_notice')) {
            $this->statusNotice = (string) session('pos_notice');
        }

        if ($this->order->status === 'paid') {
            $this->showReceiptModal = true;
        }
    }

    public function selectCategory(?int $categoryId): void
    {
        $this->selectedCategoryId = $categoryId;
    }

    public function customizeProduct(int $productId): void
    {
        if ($this->order->status !== 'open') {
            return;
        }

        $this->statusNotice = null;

        $product = Product::query()
            ->with(['category.extraIngredients', 'recipes.ingredient'])
            ->findOrFail($productId);

        // Productos directos sin receta modificable ni extras asignados se agregan en 1 toque sin modal
        if (! $product->hasModifiableRecipe() && ! $product->hasModifiers() && ! $product->requires_kitchen) {
            $this->addSimpleProduct($product);

            return;
        }

        $this->openModifierModal($product);
    }

    public function selectProduct(int $productId): void
    {
        if ($this->order->status !== 'open') {
            return;
        }

        $this->statusNotice = null;

        $product = Product::query()
            ->with(['recipes.ingredient'])
            ->findOrFail($productId);

        if ($product->hasModifiableRecipe()) {
            $this->openModifierModal($product);

            return;
        }

        $this->addSimpleProduct($product);
    }

    protected function addSimpleProduct(Product $product): void
    {
        // Solo agrupar con un ítem pendiente (nunca modificar uno ya enviado a cocina)
        $existingPending = $this->order->items()
            ->where('product_id', $product->id)
            ->where('status', 'pending')
            ->whereNull('notes')
            ->whereDoesntHave('modifiers')
            ->first();

        if ($existingPending) {
            $existingPending->quantity += 1;
            $existingPending->line_total = ((float) $existingPending->unit_price + (float) $existingPending->modifiers_price) * $existingPending->quantity;
            $existingPending->save();
        } else {
            OrderItem::create([
                'order_id' => $this->order->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => $product->price,
                'modifiers_price' => 0,
                'line_total' => $product->price,
                'notes' => null,
                'sent_to_kitchen' => false,
                'status' => 'pending',
                'kitchen_status' => $product->requires_kitchen ? 'queued' : 'none',
                'inventory_deducted' => false,
            ]);
        }

        $this->order->recalculateTotals();
        $this->order->refresh();
    }

    protected function openModifierModal(Product $product): void
    {
        $this->modalProductId = $product->id;
        $this->modalQuantity = 1;
        $this->removedIngredientIds = [];
        $this->swappedIngredients = [];
        $this->extraQuantities = [];
        $this->modalNotes = '';
        $this->showModifierModal = true;
    }

    public function closeModifierModal(): void
    {
        $this->showModifierModal = false;
        $this->modalProductId = null;
    }

    public function toggleRemoveIngredient(int $ingredientId): void
    {
        $currentlyRemoved = ! empty($this->removedIngredientIds[$ingredientId]);

        if ($currentlyRemoved) {
            unset($this->removedIngredientIds[$ingredientId]);
        } else {
            $this->removedIngredientIds[$ingredientId] = true;
            unset($this->swappedIngredients[$ingredientId]);
        }
    }

    public function incrementExtra(int $ingredientId): void
    {
        $this->extraQuantities[$ingredientId] = ($this->extraQuantities[$ingredientId] ?? 0) + 1;
    }

    public function decrementExtra(int $ingredientId): void
    {
        $current = $this->extraQuantities[$ingredientId] ?? 0;
        if ($current <= 1) {
            unset($this->extraQuantities[$ingredientId]);
        } else {
            $this->extraQuantities[$ingredientId] = $current - 1;
        }
    }

    public function confirmAddProduct(): void
    {
        if (! $this->modalProductId || $this->order->status !== 'open') {
            return;
        }

        $product = Product::query()
            ->with(['category.extraIngredients', 'recipes.ingredient'])
            ->findOrFail($this->modalProductId);

        $allowedExtrasById = $product->availableModifiers()->keyBy('id');
        $quantity = max(1, (int) $this->modalQuantity);

        DB::transaction(function () use ($product, $allowedExtrasById, $quantity): void {
            $modifiersToCreate = [];
            $modifiersUnitPrice = 0.0;

            foreach ($product->recipes as $recipe) {
                $ingredient = $recipe->ingredient;
                $isRemoved = $recipe->is_removable && ! empty($this->removedIngredientIds[$ingredient->id]);

                if ($isRemoved) {
                    $modifiersToCreate[] = [
                        'type' => 'remove',
                        'original_ingredient_id' => $ingredient->id,
                        'replacement_ingredient_id' => null,
                        'quantity' => $recipe->quantity,
                        'extra_price' => 0,
                    ];

                    continue;
                }

                $replacementId = $this->swappedIngredients[$ingredient->id] ?? null;
                if ($replacementId) {
                    $replacement = Ingredient::find((int) $replacementId);
                    if ($replacement && $ingredient->canSwapWith($replacement)) {
                        $modifiersToCreate[] = [
                            'type' => 'swap',
                            'original_ingredient_id' => $ingredient->id,
                            'replacement_ingredient_id' => $replacement->id,
                            'quantity' => $recipe->quantity,
                            'extra_price' => 0,
                        ];
                    }
                }
            }

            foreach ($this->extraQuantities as $extraIngredientId => $count) {
                $count = (int) $count;
                if ($count <= 0) {
                    continue;
                }

                /** @var Ingredient|null $extraIngredient */
                $extraIngredient = $allowedExtrasById->get((int) $extraIngredientId);

                if (! $extraIngredient) {
                    continue;
                }

                $extraPriceTotal = (float) $extraIngredient->extra_price * $count;
                $extraQtyTotal = (float) $extraIngredient->extra_quantity * $count;
                $modifiersUnitPrice += $extraPriceTotal;

                $modifiersToCreate[] = [
                    'type' => 'extra',
                    'original_ingredient_id' => null,
                    'replacement_ingredient_id' => $extraIngredient->id,
                    'quantity' => $extraQtyTotal,
                    'extra_price' => $extraPriceTotal,
                ];
            }

            $lineTotal = ((float) $product->price + $modifiersUnitPrice) * $quantity;

            $orderItem = OrderItem::create([
                'order_id' => $this->order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->price,
                'modifiers_price' => $modifiersUnitPrice,
                'line_total' => $lineTotal,
                'notes' => trim($this->modalNotes) !== '' ? trim($this->modalNotes) : null,
                'sent_to_kitchen' => false,
                'status' => 'pending',
                'kitchen_status' => $product->requires_kitchen ? 'queued' : 'none',
                'inventory_deducted' => false,
            ]);

            foreach ($modifiersToCreate as $modData) {
                OrderItemModifier::create(array_merge($modData, [
                    'order_item_id' => $orderItem->id,
                ]));
            }

            $this->order->recalculateTotals();
        });

        $this->statusNotice = null;
        $this->order->refresh();
        $this->closeModifierModal();
    }

    public function incrementItem(int $itemId): void
    {
        if ($this->order->status !== 'open') {
            return;
        }

        $item = $this->order->items()->where('status', 'pending')->find($itemId);
        if (! $item) {
            return;
        }

        $item->quantity += 1;
        $item->line_total = ((float) $item->unit_price + (float) $item->modifiers_price) * $item->quantity;
        $item->save();

        $this->order->recalculateTotals();
        $this->order->refresh();
    }

    public function decrementItem(int $itemId)
    {
        if ($this->order->status !== 'open') {
            return null;
        }

        $item = $this->order->items()->where('status', 'pending')->find($itemId);
        if (! $item) {
            return null;
        }

        if ($item->quantity <= 1) {
            $item->delete();
        } else {
            $item->quantity -= 1;
            $item->line_total = ((float) $item->unit_price + (float) $item->modifiers_price) * $item->quantity;
            $item->save();
        }

        $this->order->recalculateTotals();
        $this->order->refresh();

        return $this->releaseEmptyOrderIfNeeded();
    }

    /**
     * Si el ítem está 'pending' se elimina directo de BD sin tocar inventario.
     * Si ya está 'sent' (en cocina), abre el Modal de Cancelación (Devolución vs. Merma).
     */
    public function requestRemoveItem(int $itemId)
    {
        if ($this->order->status !== 'open') {
            return null;
        }

        $item = $this->order->items()->find($itemId);
        if (! $item) {
            return null;
        }

        if ($item->status === 'pending' && ! $item->inventory_deducted) {
            $item->delete();
            $this->order->recalculateTotals();
            $this->order->refresh();

            return $this->releaseEmptyOrderIfNeeded();
        }

        if ($item->status === 'sent') {
            $this->cancelItemId = $item->id;
            $this->cancellationReason = '';
            $this->adminAuthPin = '';
            $this->cancelError = null;
            $this->showCancelModal = true;
        }

        return null;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelItemId = null;
        $this->cancellationReason = '';
        $this->adminAuthPin = '';
        $this->cancelError = null;
    }

    public function resolveItemCancellation(string $resolution, InventoryDeductionService $deductionService)
    {
        if (! $this->cancelItemId || $this->order->status !== 'open') {
            return null;
        }

        $item = $this->order->items()->find($this->cancelItemId);
        if (! $item) {
            $this->closeCancelModal();

            return null;
        }

        $reason = trim($this->cancellationReason);

        if (! Auth::user()?->isAdmin()) {
            $authorizer = $this->findActiveAdminByPin($this->adminAuthPin);

            if (! $authorizer) {
                $this->cancelError = 'PIN de administrador inválido. Se requiere autorización para anular platos en cocina.';
                $this->adminAuthPin = '';

                return null;
            }

            $authTag = "(Autorizado por: {$authorizer->name})";
            $reason = $reason !== '' ? "{$reason} {$authTag}" : "Cancelación en cocina {$authTag}";
        }

        $finalReason = $reason !== '' ? $reason : null;
        $tableName = $this->order->table_name;
        $deductionService->cancelOrderItem($item, $resolution, $finalReason);

        $actorName = Auth::user()?->name ?? 'Usuario';
        PosNotification::record(
            'order_cancelled',
            'Cancelación',
            "{$actorName} canceló un ítem en {$tableName}",
            Auth::id()
        );

        $this->order->refresh();
        $this->closeCancelModal();
        $this->statusNotice = $resolution === 'restock'
            ? 'Ítem cancelado: ingredientes devueltos al inventario.'
            : 'Ítem cancelado: registrado como merma en el Kardex.';

        $this->dispatch('inventory-updated');

        return $this->releaseEmptyOrderIfNeeded();
    }

    public function openCancelOrderModal(): void
    {
        if ($this->order->status !== 'open') {
            return;
        }

        $hasActive = $this->order->items()->whereIn('status', ['pending', 'sent'])->exists();
        if (! $hasActive) {
            return;
        }

        $this->cancelOrderReason = '';
        $this->cancelOrderResolution = 'restock';
        $this->cancelOrderAdminPin = '';
        $this->cancelOrderError = null;
        $this->showCancelOrderModal = true;
    }

    public function closeCancelOrderModal(): void
    {
        $this->showCancelOrderModal = false;
        $this->cancelOrderReason = '';
        $this->cancelOrderResolution = 'restock';
        $this->cancelOrderAdminPin = '';
        $this->cancelOrderError = null;
    }

    public function confirmCancelEntireOrder(InventoryDeductionService $deductionService)
    {
        if ($this->order->status !== 'open') {
            return null;
        }

        $reason = trim($this->cancelOrderReason);
        if (mb_strlen($reason) < 3) {
            $this->cancelOrderError = 'Ingresa un motivo claro para anular la venta.';

            return null;
        }

        $hasSentItems = $this->order->items()->where('status', 'sent')->exists();
        $resolution = $hasSentItems ? $this->cancelOrderResolution : 'restock';

        if (! in_array($resolution, ['restock', 'waste'], true)) {
            $this->cancelOrderError = 'Selecciona si los platos en cocina vuelven al stock o se registran como merma.';

            return null;
        }

        // SIEMPRE exigir PIN de un administrador activo para anulación total
        $authorizer = $this->findActiveAdminByPin($this->cancelOrderAdminPin);
        if (! $authorizer) {
            $this->cancelOrderError = 'PIN de administrador inválido. No se anuló la venta.';
            $this->cancelOrderAdminPin = '';

            return null;
        }

        $tableName = $this->order->table_name;
        $fullReason = "{$reason} (Autorizado por: {$authorizer->name})";

        $deductionService->cancelEntireOrder($this->order, $resolution, $fullReason);

        $actorName = Auth::user()?->name ?? 'Usuario';
        PosNotification::record(
            'order_cancelled',
            'Cancelación',
            "{$actorName} canceló la orden en {$tableName}",
            Auth::id()
        );

        $this->closeCancelOrderModal();
        $this->dispatch('inventory-updated');
        session()->flash('pos_alert', "Venta de {$tableName} anulada correctamente.");

        return $this->redirectRoute('pos.tables', navigate: true);
    }

    protected function findActiveAdminByPin(string $rawPin): ?User
    {
        $pin = trim($rawPin);
        if (strlen($pin) !== 4 || ! ctype_digit($pin)) {
            return null;
        }

        return User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->get()
            ->first(fn (User $admin): bool => $admin->verifyPin($pin));
    }

    /**
     * Si la orden abierta queda con 0 ítems activos, la elimina (si no tiene historial)
     * o la marca como 'cancelled' y libera la mesa redirigiendo a /.
     */
    protected function releaseEmptyOrderIfNeeded()
    {
        if ($this->order->status !== 'open') {
            return null;
        }

        $activeCount = $this->order->items()
            ->whereIn('status', ['pending', 'sent'])
            ->count();

        if ($activeCount > 0) {
            return null;
        }

        $tableName = $this->order->table_name;

        if ($this->order->items()->count() === 0) {
            $this->order->delete();
        } else {
            $this->order->forceFill([
                'status' => 'cancelled',
                'subtotal' => 0,
                'total' => 0,
            ])->save();
            $this->order->releaseLock();
        }

        $releaseMsg = $this->order->isTakeaway()
            ? "Pedido liberado ({$tableName})."
            : "Mesa liberada ({$tableName}).";
        session()->flash('pos_alert', $releaseMsg);

        return $this->redirectRoute('pos.tables', navigate: true);
    }

    public function sendToKitchen(InventoryDeductionService $deductionService): void
    {
        if ($this->order->status !== 'open') {
            return;
        }

        // Guarda estricta: si no hay ítems pendientes que requieran cocina ($pendingKitchenCount === 0),
        // no ejecutar envío a cocina ni disparar notificaciones.
        $hasPendingKitchenItems = $this->order->items()
            ->where('status', 'pending')
            ->where('inventory_deducted', false)
            ->whereHas('product', fn ($q) => $q->where('requires_kitchen', true))
            ->exists();

        if (! $hasPendingKitchenItems) {
            $hasPendingDirectItems = $this->order->items()
                ->where('status', 'pending')
                ->where('inventory_deducted', false)
                ->exists();

            if (! $hasPendingDirectItems) {
                $this->statusNotice = 'No hay platillos nuevos por enviar a cocina.';
            }

            return;
        }

        $sentItems = $deductionService->sendPendingItemsToKitchen($this->order);

        if (empty($sentItems)) {
            return;
        }

        $this->kitchenItemIds = collect($sentItems)->pluck('id')->all();
        $this->statusNotice = null;
        $this->order->refresh();
        $this->showKitchenModal = true;

        $actorName = Auth::user()?->name ?? 'Usuario';
        PosNotification::record(
            'order_sent',
            'Orden a Cocina',
            "{$actorName} en {$this->order->table_name} mandó orden a cocina",
            Auth::id()
        );

        $this->dispatch('inventory-updated');
        $this->dispatch('pos-sound', type: 'sent');
    }

    /**
     * Confirma una orden que contiene únicamente productos directos (requires_kitchen = false),
     * descuenta inventario, deja kitchen_status = 'none' (sin pasar por /cocina) y notifica a Caja.
     */
    public function confirmDirectOrder(InventoryDeductionService $deductionService): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        if ($this->order->status !== 'open') {
            return;
        }

        $hasPendingKitchenItems = $this->order->items()
            ->where('status', 'pending')
            ->where('inventory_deducted', false)
            ->whereHas('product', fn ($q) => $q->where('requires_kitchen', true))
            ->exists();

        if ($hasPendingKitchenItems) {
            return;
        }

        $hasPendingDirectItems = $this->order->items()
            ->where('status', 'pending')
            ->where('inventory_deducted', false)
            ->whereHas('product', fn ($q) => $q->where('requires_kitchen', false))
            ->exists();

        if (! $hasPendingDirectItems) {
            return;
        }

        $deductionService->sendPendingItemsToKitchen($this->order);

        $this->order->refresh();

        $actorName = Auth::user()?->name ?? 'Usuario';
        PosNotification::record(
            'order_modified',
            'Pedido Directo',
            "{$actorName} registró pedido directo en {$this->order->table_name} listo para caja",
            Auth::id()
        );

        $this->statusNotice = 'Pedido directo confirmado y avisado a caja.';
        $this->dispatch('inventory-updated');
        $this->dispatch('pos-sound', type: 'sent');
    }

    /**
     * Marca un ítem entregable (directo con kitchen_status = 'none' o de cocina con kitchen_status = 'ready')
     * como 'delivered'. Permitido para admin, cajero y mesero en órdenes abiertas o pagadas sin liberar.
     */
    public function markItemDelivered(int $orderItemId): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        $isEligibleOrder = $this->order->status === 'open'
            || ($this->order->status === 'paid' && $this->order->table_released_at === null);

        if (! $isEligibleOrder) {
            return;
        }

        $item = $this->order->items()
            ->with('product')
            ->whereKey($orderItemId)
            ->whereIn('status', ['pending', 'sent'])
            ->first();

        if (! $item) {
            return;
        }

        $isDirect = ! (bool) ($item->product?->requires_kitchen ?? true);
        $canDeliver = ($isDirect && $item->kitchen_status === 'none')
            || (! $isDirect && $item->status === 'sent' && $item->kitchen_status === 'ready');

        if (! $canDeliver) {
            return;
        }

        $item->forceFill(['kitchen_status' => 'delivered'])->save();
        $this->order->refresh();
    }

    /**
     * Alterna el estado de entrega de un ítem entre 'delivered' y su estado entregable anterior ('none' o 'ready').
     */
    public function toggleItemDelivered(int $orderItemId): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        $isEligibleOrder = $this->order->status === 'open'
            || ($this->order->status === 'paid' && $this->order->table_released_at === null);

        if (! $isEligibleOrder) {
            return;
        }

        $item = $this->order->items()
            ->with('product')
            ->whereKey($orderItemId)
            ->whereIn('status', ['pending', 'sent'])
            ->first();

        if (! $item) {
            return;
        }

        if ($item->kitchen_status === 'delivered') {
            $isDirect = ! (bool) ($item->product?->requires_kitchen ?? true);
            $item->forceFill(['kitchen_status' => $isDirect ? 'none' : 'ready'])->save();
            $this->order->refresh();

            return;
        }

        $this->markItemDelivered($orderItemId);
    }

    /**
     * Marca todos los ítems pendientes de entrega de la orden actual como 'delivered'.
     */
    public function markAllDeliverableAsDelivered(): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        $isEligibleOrder = $this->order->status === 'open'
            || ($this->order->status === 'paid' && $this->order->table_released_at === null);

        if (! $isEligibleOrder) {
            return;
        }

        $items = $this->order->items()
            ->with('product')
            ->whereIn('status', ['pending', 'sent'])
            ->get();

        foreach ($items as $item) {
            $isDirect = ! (bool) ($item->product?->requires_kitchen ?? true);
            $canDeliver = ($isDirect && $item->kitchen_status === 'none')
                || (! $isDirect && $item->status === 'sent' && $item->kitchen_status === 'ready');

            if ($canDeliver) {
                $item->forceFill(['kitchen_status' => 'delivered'])->save();
            }
        }

        $this->order->refresh();
    }

    public function reprintKitchenTicket(): void
    {
        $sentIds = $this->order->items()
            ->where('status', 'sent')
            ->where('kitchen_status', '!=', 'none')
            ->whereHas('product', fn ($q) => $q->where('requires_kitchen', true))
            ->pluck('id')
            ->all();

        if (empty($sentIds)) {
            $this->statusNotice = 'No hay platillos en cocina para reimprimir.';

            return;
        }

        $this->kitchenItemIds = $sentIds;
        $this->statusNotice = null;
        $this->showKitchenModal = true;
    }

    public function closeKitchenModal(): void
    {
        $this->showKitchenModal = false;
    }

    public function openCheckoutModal(CashShiftService $cashShiftService): void
    {
        if (! Auth::user()?->canCharge()) {
            $this->statusNotice = $this->order->isTakeaway()
                ? 'Solo el Cajero Admin puede cobrar un pedido Para Llevar.'
                : 'Solo el Cajero Admin puede cobrar una mesa.';

            return;
        }

        if (! $cashShiftService->getCurrentOpenShift()) {
            $this->showNoShiftAlert = true;
            $this->statusNotice = 'No hay un turno de caja abierto. Abre turno en Caja antes de cobrar.';

            return;
        }

        $this->showNoShiftAlert = false;

        $hasActiveItems = $this->order->items()
            ->whereIn('status', ['pending', 'sent'])
            ->exists();

        if ($this->order->status !== 'open' || ! $hasActiveItems) {
            return;
        }

        $this->order->recalculateTotals();
        $this->order->refresh();

        $this->checkoutError = null;
        $this->resetValidation();
        $this->paymentMethod = 'Efectivo';
        $this->paymentReference = '';
        $this->mixedReference1 = '';
        $this->mixedReference2 = '';
        $this->cashReceived = (string) (int) round((float) $this->order->total);
        $this->mixedMethod1 = 'Efectivo';
        $this->mixedAmount1 = (string) (int) round((float) $this->order->total / 2);
        $this->mixedMethod2 = 'Nequi';
        $this->mixedAmount2 = (string) ((int) round((float) $this->order->total) - (int) round((float) $this->order->total / 2));

        // Pre-activar si es mesa principal (no Para Llevar ni subcuenta dividida) y aún hay ítems en cocina sin marcar listos
        $this->keepTableOccupied = ! $this->order->isTakeaway()
            && ! $this->order->isSplitSubAccount()
            && $this->order->items()
                ->where('status', 'sent')
                ->whereIn('kitchen_status', ['queued', 'preparing'])
                ->exists();

        $this->showCheckoutModal = true;
    }

    public function closeCheckoutModal(): void
    {
        $this->showCheckoutModal = false;
        $this->checkoutError = null;
        $this->paymentReference = '';
        $this->mixedReference1 = '';
        $this->mixedReference2 = '';
        $this->resetValidation();
    }

    protected function isDigitalPaymentMethod(string $method): bool
    {
        return mb_strtolower(trim($method)) !== 'efectivo';
    }

    public function confirmPayment(InventoryDeductionService $deductionService, CashShiftService $cashShiftService): void
    {
        if (! Auth::user()?->canCharge()) {
            $this->statusNotice = $this->order->isTakeaway()
                ? 'Solo el Cajero Admin puede cobrar un pedido Para Llevar.'
                : 'Solo el Cajero Admin puede cobrar una mesa.';

            return;
        }

        if ($this->order->isTakeaway() || $this->order->isSplitSubAccount()) {
            $this->keepTableOccupied = false;
        }

        if ($this->order->status !== 'open') {
            return;
        }

        $openShift = $cashShiftService->getCurrentOpenShift();
        if (! $openShift) {
            $this->showCheckoutModal = false;
            $this->showNoShiftAlert = true;
            $this->statusNotice = 'No hay un turno de caja abierto. Abre turno en Caja antes de cobrar.';

            return;
        }

        $this->checkoutError = null;
        $this->resetValidation();

        $this->order->recalculateTotals();
        $total = (float) $this->order->total;

        $hasActiveItems = $this->order->items()
            ->whereIn('status', ['pending', 'sent'])
            ->exists();

        if ($total <= 0 || ! $hasActiveItems) {
            $this->checkoutError = 'Agrega al menos un producto activo antes de cobrar.';

            return;
        }

        $paymentDetails = [];
        $orderReference = null;

        if ($this->paymentMethod === 'Efectivo') {
            $received = (float) ($this->cashReceived !== '' ? $this->cashReceived : $total);
            if ($received < $total) {
                $this->checkoutError = 'El monto recibido en efectivo es menor al total de la orden.';

                return;
            }
            $paymentDetails = [
                'received' => $received,
                'change' => round($received - $total, 2),
            ];
        } elseif ($this->paymentMethod === 'Pago Mixto') {
            $amt1 = max(0, (float) $this->mixedAmount1);
            $amt2 = max(0, (float) $this->mixedAmount2);

            if ($amt1 <= 0 || $amt2 <= 0) {
                $this->checkoutError = 'Ingresa montos mayores a cero para ambos métodos de pago.';

                return;
            }

            if (($amt1 + $amt2) < $total) {
                $this->checkoutError = 'La suma del pago mixto debe cubrir el total de la orden.';

                return;
            }

            $ref1 = null;
            if ($this->isDigitalPaymentMethod($this->mixedMethod1)) {
                $candidate1 = trim($this->mixedReference1);
                if (! preg_match('/^\d{6}$/', $candidate1)) {
                    $msg = "Ingresa los últimos 6 dígitos numéricos del comprobante para {$this->mixedMethod1}.";
                    $this->addError('mixedReference1', $msg);
                    $this->checkoutError = $msg;

                    return;
                }
                $ref1 = $candidate1;
            }

            $ref2 = null;
            if ($this->isDigitalPaymentMethod($this->mixedMethod2)) {
                $candidate2 = trim($this->mixedReference2);
                if (! preg_match('/^\d{6}$/', $candidate2)) {
                    $msg = "Ingresa los últimos 6 dígitos numéricos del comprobante para {$this->mixedMethod2}.";
                    $this->addError('mixedReference2', $msg);
                    $this->checkoutError = $msg;

                    return;
                }
                $ref2 = $candidate2;
            }

            $refs = array_values(array_filter([$ref1, $ref2]));
            $orderReference = empty($refs) ? null : implode('/', $refs);

            $paymentDetails = [
                'splits' => [
                    ['method' => $this->mixedMethod1, 'amount' => $amt1, 'reference' => $ref1],
                    ['method' => $this->mixedMethod2, 'amount' => $amt2, 'reference' => $ref2],
                ],
                'change' => round(($amt1 + $amt2) - $total, 2),
            ];
        } else {
            $candidate = trim($this->paymentReference);
            if (! preg_match('/^\d{6}$/', $candidate)) {
                $msg = "Ingresa los últimos 6 dígitos numéricos del comprobante de {$this->paymentMethod}.";
                $this->addError('paymentReference', $msg);
                $this->checkoutError = $msg;

                return;
            }

            $orderReference = $candidate;
            $paymentDetails = [
                'method' => $this->paymentMethod,
                'amount' => $total,
                'reference' => $orderReference,
            ];
        }

        DB::transaction(function () use ($deductionService, $paymentDetails, $openShift, $orderReference): void {
            // 1. Red de seguridad: si aún quedan ítems pendientes, descontar inventario automáticamente
            if ($this->order->items()->where('status', 'pending')->exists()) {
                $deductionService->sendPendingItemsToKitchen($this->order);
            }

            // 2. Marcar orden como pagada y amarrar al turno de caja abierto
            $tableReleasedAt = ($this->order->isTakeaway() || $this->order->isSplitSubAccount() || ! $this->keepTableOccupied)
                ? now()
                : null;

            $this->order->forceFill([
                'status' => 'paid',
                'cash_shift_id' => $openShift->id,
                'payment_method' => $this->paymentMethod,
                'reference' => $orderReference,
                'payment_details' => $paymentDetails,
                'inventory_deducted' => true,
                'paid_at' => now(),
                'table_released_at' => $tableReleasedAt,
            ])->save();

            // 3. Liberar bloqueo de mesa
            $this->order->releaseLock();
        });

        $this->order->refresh();
        $this->showCheckoutModal = false;
        $this->showReceiptModal = true;

        $actorName = Auth::user()?->name ?? 'Caja';
        if ($this->order->isTakeaway()) {
            PosNotification::record(
                'order_paid',
                'Para Llevar Cobrado',
                "{$actorName} cobró pedido Para Llevar (#{$this->order->id}) — Ya puede entregar",
                Auth::id()
            );
        } else {
            PosNotification::record(
                'order_paid',
                'Mesa Cobrada',
                "{$actorName} cobró {$this->order->table_name}",
                Auth::id()
            );
        }

        $this->dispatch('inventory-updated');
    }

    /**
     * Retorna los números de mesa actualmente Libres (sin orden abierta activa ni pagada sin liberar).
     *
     * @return array<int, int>
     */
    protected function getAvailableTableNumbers(int $totalTables): array
    {
        $expirationThreshold = now()->subMinutes(Order::LOCK_TTL_MINUTES);

        $occupiedOpenNames = Order::query()
            ->where('status', 'open')
            ->where(function ($q) use ($expirationThreshold): void {
                $q->whereHas('items', fn ($iq) => $iq->whereIn('status', ['pending', 'sent']))
                    ->orWhere('locked_at', '>', $expirationThreshold);
            })
            ->pluck('table_name')
            ->all();

        $paidUnreleasedNames = Order::query()
            ->where('status', 'paid')
            ->whereNull('table_released_at')
            ->pluck('table_name')
            ->all();

        $busyNames = array_flip(array_merge($occupiedOpenNames, $paidUnreleasedNames, [$this->order->table_name]));

        $free = [];
        for ($i = 1; $i <= $totalTables; $i++) {
            if (! isset($busyNames["Mesa {$i}"])) {
                $free[] = $i;
            }
        }

        return $free;
    }

    public function openTransferModal(): void
    {
        if ($this->order->status !== 'open' || $this->order->isTakeaway() || $this->order->isSplitSubAccount()) {
            return;
        }

        $this->transferError = null;
        $this->showTransferModal = true;
    }

    public function closeTransferModal(): void
    {
        $this->showTransferModal = false;
        $this->transferError = null;
    }

    public function transferTable(int $newTableNumber): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        if ($this->order->status !== 'open' || $this->order->isTakeaway() || $this->order->isSplitSubAccount()) {
            return;
        }

        $settings = BusinessSetting::current();
        if ($newTableNumber < 1 || $newTableNumber > (int) $settings->total_tables) {
            $this->transferError = 'La mesa seleccionada no existe.';

            return;
        }

        $previousTableName = $this->order->table_name;
        $targetTableName = "Mesa {$newTableNumber}";
        if ($targetTableName === $previousTableName) {
            $this->closeTransferModal();

            return;
        }

        $moved = DB::transaction(function () use ($targetTableName): bool {
            $expirationThreshold = now()->subMinutes(Order::LOCK_TTL_MINUTES);

            $hasOpenOrder = Order::query()
                ->where('table_name', $targetTableName)
                ->where('status', 'open')
                ->where('id', '!=', $this->order->id)
                ->where(function ($q) use ($expirationThreshold): void {
                    $q->whereHas('items', fn ($iq) => $iq->whereIn('status', ['pending', 'sent']))
                        ->orWhere('locked_at', '>', $expirationThreshold);
                })
                ->lockForUpdate()
                ->exists();

            $hasPaidUnreleased = Order::query()
                ->where('table_name', $targetTableName)
                ->where('status', 'paid')
                ->whereNull('table_released_at')
                ->lockForUpdate()
                ->exists();

            if ($hasOpenOrder || $hasPaidUnreleased) {
                return false;
            }

            $this->order->forceFill([
                'table_name' => $targetTableName,
            ])->save();

            return true;
        });

        if (! $moved) {
            $this->transferError = "{$targetTableName} está ocupada o pendiente por liberar. Elige otra mesa libre.";

            return;
        }

        $this->order->refresh();
        $this->showTransferModal = false;
        $this->transferError = null;
        $this->statusNotice = "Pedido movido a {$targetTableName}.";

        $actorName = Auth::user()?->name ?? 'Usuario';
        PosNotification::record(
            'order_modified',
            'Pedido Modificado',
            "{$actorName} modificó el pedido de {$previousTableName} → {$targetTableName}",
            Auth::id()
        );
    }

    public function openSplitModal(): void
    {
        if ($this->order->status !== 'open') {
            return;
        }

        $activeItems = $this->order->items()
            ->whereIn('status', ['pending', 'sent'])
            ->get();

        if ((int) $activeItems->sum('quantity') < 2) {
            $this->statusNotice = 'Necesitas al menos 2 unidades activas para dividir la cuenta.';

            return;
        }

        $this->splitQuantities = $activeItems
            ->mapWithKeys(fn (OrderItem $item): array => [$item->id => 0])
            ->all();

        $this->splitError = null;
        $this->showSplitModal = true;
    }

    public function closeSplitModal(): void
    {
        $this->showSplitModal = false;
        $this->splitQuantities = [];
        $this->splitError = null;
    }

    public function incrementSplitItem(int $itemId): void
    {
        $item = $this->order->items()
            ->whereIn('status', ['pending', 'sent'])
            ->find($itemId);

        if (! $item) {
            return;
        }

        $current = (int) ($this->splitQuantities[$itemId] ?? 0);
        if ($current < (int) $item->quantity) {
            $this->splitQuantities[$itemId] = $current + 1;
            $this->splitError = null;
        }
    }

    public function decrementSplitItem(int $itemId): void
    {
        $current = (int) ($this->splitQuantities[$itemId] ?? 0);
        if ($current > 0) {
            $this->splitQuantities[$itemId] = $current - 1;
            $this->splitError = null;
        }
    }

    public function splitOrder()
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        if ($this->order->status !== 'open') {
            return null;
        }

        $activeItems = $this->order->items()
            ->with('modifiers')
            ->whereIn('status', ['pending', 'sent'])
            ->get();

        $totalUnits = (int) $activeItems->sum('quantity');
        $selectedUnits = 0;
        $plan = [];

        foreach ($activeItems as $item) {
            $moveQty = max(0, min((int) $item->quantity, (int) ($this->splitQuantities[$item->id] ?? 0)));
            if ($moveQty > 0) {
                $selectedUnits += $moveQty;
                $plan[] = ['item' => $item, 'move_qty' => $moveQty];
            }
        }

        if ($selectedUnits <= 0) {
            $this->splitError = 'Selecciona al menos 1 ítem para separar a la nueva cuenta.';

            return null;
        }

        if ($selectedUnits >= $totalUnits) {
            $this->splitError = 'Debe quedar al menos 1 ítem en la cuenta original.';

            return null;
        }

        $currentUserId = Auth::id();

        /** @var Order $newOrder */
        $newOrder = DB::transaction(function () use ($plan, $currentUserId): Order {
            $baseName = $this->order->baseTableName();

            $existingSubNames = Order::query()
                ->where('status', 'open')
                ->where('table_name', 'like', "{$baseName} (Cuenta %)")
                ->pluck('table_name')
                ->all();

            $accountNumber = 2;
            while (in_array("{$baseName} (Cuenta {$accountNumber})", $existingSubNames, true)) {
                $accountNumber++;
            }

            $createdOrder = Order::create([
                'table_name' => "{$baseName} (Cuenta {$accountNumber})",
                'status' => 'open',
                'subtotal' => 0,
                'total' => 0,
                'inventory_deducted' => false,
                'user_id' => $currentUserId,
            ]);

            foreach ($plan as $entry) {
                /** @var OrderItem $item */
                $item = $entry['item'];
                $moveQty = (int) $entry['move_qty'];
                $unitEffectivePrice = (float) $item->unit_price + (float) $item->modifiers_price;

                if ($moveQty >= (int) $item->quantity) {
                    // Movimiento completo del OrderItem: NO toca inventario ni dispara cocina
                    $item->forceFill([
                        'order_id' => $createdOrder->id,
                    ])->save();

                    InventoryMovement::query()
                        ->where('order_item_id', $item->id)
                        ->update(['order_id' => $createdOrder->id]);
                } else {
                    // Movimiento parcial: descontar cantidad en original y clonar exacto en la nueva orden
                    $remainingQty = (int) $item->quantity - $moveQty;
                    $item->forceFill([
                        'quantity' => $remainingQty,
                        'line_total' => round($unitEffectivePrice * $remainingQty, 2),
                    ])->save();

                    $clonedItem = OrderItem::create([
                        'order_id' => $createdOrder->id,
                        'product_id' => $item->product_id,
                        'quantity' => $moveQty,
                        'unit_price' => $item->unit_price,
                        'modifiers_price' => $item->modifiers_price,
                        'line_total' => round($unitEffectivePrice * $moveQty, 2),
                        'notes' => $item->notes,
                        'sent_to_kitchen' => $item->sent_to_kitchen,
                        'status' => $item->status,
                        'kitchen_status' => $item->kitchen_status,
                        'sent_to_kitchen_at' => $item->sent_to_kitchen_at,
                        'kitchen_ready_at' => $item->kitchen_ready_at,
                        'inventory_deducted' => $item->inventory_deducted,
                        'unit_cost_snapshot' => $item->unit_cost_snapshot,
                    ]);

                    foreach ($item->modifiers as $mod) {
                        OrderItemModifier::create([
                            'order_item_id' => $clonedItem->id,
                            'type' => $mod->type,
                            'original_ingredient_id' => $mod->original_ingredient_id,
                            'replacement_ingredient_id' => $mod->replacement_ingredient_id,
                            'quantity' => $mod->quantity,
                            'extra_price' => $mod->extra_price,
                        ]);
                    }
                }
            }

            $this->order->recalculateTotals();
            $createdOrder->recalculateTotals();

            $this->order->releaseLock($currentUserId);
            if ($currentUserId) {
                $createdOrder->acquireLock($currentUserId);
            }

            return $createdOrder;
        });

        $baseName = $this->order->baseTableName();
        $actorName = Auth::user()?->name ?? 'Usuario';
        PosNotification::record(
            'order_modified',
            'Pedido Modificado',
            "{$actorName} modificó el pedido de {$baseName} (cuenta dividida)",
            Auth::id()
        );

        $this->closeSplitModal();
        session()->flash('pos_notice', 'Cuenta dividida lista para cobrar.');

        return $this->redirectRoute('pos.terminal', ['order' => $newOrder->id], navigate: true);
    }

    public function backToTables()
    {
        $currentUserId = Auth::id();

        if ($this->order->status === 'open') {
            $this->order->releaseLock($currentUserId);

            $activeCount = $this->order->items()
                ->whereIn('status', ['pending', 'sent'])
                ->count();

            if ($activeCount === 0) {
                if ($this->order->items()->count() === 0) {
                    $this->order->delete();
                } else {
                    $this->order->forceFill([
                        'status' => 'cancelled',
                        'subtotal' => 0,
                        'total' => 0,
                    ])->save();
                    $this->order->releaseLock();
                }
            }
        }

        return $this->redirectRoute('pos.tables', navigate: true);
    }

    public function render()
    {
        $settings = BusinessSetting::current();

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products as active_products_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $totalProductsCount = Product::query()
            ->where('is_active', true)
            ->count();

        $productsQuery = Product::query()
            ->where('is_active', true)
            ->with(['category.extraIngredients', 'recipes.ingredient'])
            ->orderBy('name');

        if (trim($this->productSearch) !== '') {
            $term = trim($this->productSearch);
            $productsQuery->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $products = $productsQuery->get();

        $order = $this->order->load([
            'items.product.category',
            'items.modifiers.originalIngredient',
            'items.modifiers.replacementIngredient',
        ]);

        $activeItems = $order->items
            ->whereIn('status', ['pending', 'sent'])
            ->values();

        $cancelledItems = $order->items
            ->whereIn('status', ['cancelled_restocked', 'cancelled_wasted'])
            ->values();

        $pendingItems = $activeItems->where('status', 'pending');
        $sentItemsCollection = $activeItems->where('status', 'sent');

        $pendingCount = $pendingItems->count();
        $pendingKitchenCount = $pendingItems
            ->filter(fn (OrderItem $item): bool => (bool) ($item->product?->requires_kitchen ?? true))
            ->count();
        $pendingDirectCount = $pendingItems
            ->filter(fn (OrderItem $item): bool => ! (bool) ($item->product?->requires_kitchen ?? true))
            ->count();

        $sentCount = $sentItemsCollection->count();
        $sentKitchenItems = $sentItemsCollection
            ->filter(fn (OrderItem $item): bool => (bool) ($item->product?->requires_kitchen ?? true) && $item->kitchen_status !== 'none');
        $sentKitchenCount = $sentKitchenItems->count();
        $sentKitchenReadyCount = $sentKitchenItems
            ->filter(fn (OrderItem $item): bool => in_array($item->kitchen_status, ['plated', 'ready', 'delivered'], true))
            ->count();
        $sentDirectCount = $sentItemsCollection
            ->filter(fn (OrderItem $item): bool => ! (bool) ($item->product?->requires_kitchen ?? true) || $item->kitchen_status === 'none')
            ->count();

        $canManageDelivery = $order->status === 'open'
            || ($order->status === 'paid' && $order->table_released_at === null);

        $deliverableItemsCount = $canManageDelivery
            ? $activeItems->filter(function (OrderItem $item): bool {
                $isDirect = ! (bool) ($item->product?->requires_kitchen ?? true);

                return ($isDirect && $item->kitchen_status === 'none')
                    || (! $isDirect && $item->status === 'sent' && $item->kitchen_status === 'ready');
            })->count()
            : 0;

        $deliveredItemsCount = $activeItems
            ->filter(fn (OrderItem $item): bool => $item->kitchen_status === 'delivered')
            ->count();

        $isTakeaway = $order->isTakeaway();
        $productQuantitiesInOrder = $activeItems
            ->groupBy('product_id')
            ->map(fn ($items): int => (int) $items->sum('quantity'))
            ->all();

        $hasOpenModal = $this->showModifierModal
            || $this->showCancelModal
            || $this->showCancelOrderModal
            || $this->showCheckoutModal
            || $this->showKitchenModal
            || $this->showReceiptModal
            || $this->showTransferModal
            || $this->showSplitModal;

        $availableTables = $this->showTransferModal
            ? $this->getAvailableTableNumbers((int) $settings->total_tables)
            : [];

        $totalActiveUnits = (int) $activeItems->sum('quantity');
        $splitSelectedUnits = 0;
        $splitSelectedTotal = 0.0;
        if ($this->showSplitModal) {
            foreach ($activeItems as $aItem) {
                $qty = max(0, min((int) $aItem->quantity, (int) ($this->splitQuantities[$aItem->id] ?? 0)));
                $splitSelectedUnits += $qty;
                $splitSelectedTotal += ((float) $aItem->unit_price + (float) $aItem->modifiers_price) * $qty;
            }
        }
        $splitRemainingTotal = max(0.0, (float) $order->total - $splitSelectedTotal);

        $cancelItem = $this->cancelItemId
            ? $order->items->firstWhere('id', $this->cancelItemId)
            : null;

        $modalProduct = $this->modalProductId
            ? Product::query()->with(['category.extraIngredients', 'recipes.ingredient'])->find($this->modalProductId)
            : null;

        $extras = $modalProduct
            ? $modalProduct->availableModifiers()
            : collect();

        $substitutionGroups = $modalProduct
            ? Ingredient::query()
                ->whereNotNull('substitution_group')
                ->orderBy('name')
                ->get()
                ->groupBy('substitution_group')
            : collect();

        $modalEstimatedUnitPrice = 0.0;
        if ($modalProduct) {
            $modalEstimatedUnitPrice = (float) $modalProduct->price;
            foreach ($this->extraQuantities as $extraId => $count) {
                $extra = $extras->firstWhere('id', (int) $extraId);
                if ($extra && $count > 0) {
                    $modalEstimatedUnitPrice += (float) $extra->extra_price * (int) $count;
                }
            }
        }

        return view('livewire.pos-terminal', [
            'settings' => $settings,
            'isAdmin' => Auth::user()?->isAdmin() ?? false,
            'canCharge' => Auth::user()?->canCharge() ?? false,
            'hasOpenShift' => app(CashShiftService::class)->getCurrentOpenShift() !== null,
            'categories' => $categories,
            'totalProductsCount' => $totalProductsCount,
            'products' => $products,
            'productQuantitiesInOrder' => $productQuantitiesInOrder,
            'order' => $order,
            'activeItems' => $activeItems,
            'cancelledItems' => $cancelledItems,
            'pendingCount' => $pendingCount,
            'pendingKitchenCount' => $pendingKitchenCount,
            'pendingDirectCount' => $pendingDirectCount,
            'sentCount' => $sentCount,
            'sentKitchenCount' => $sentKitchenCount,
            'sentKitchenReadyCount' => $sentKitchenReadyCount,
            'sentDirectCount' => $sentDirectCount,
            'canManageDelivery' => $canManageDelivery,
            'deliverableItemsCount' => $deliverableItemsCount,
            'deliveredItemsCount' => $deliveredItemsCount,
            'isTakeaway' => $isTakeaway,
            'hasOpenModal' => $hasOpenModal,
            'cancelItem' => $cancelItem,
            'modalProduct' => $modalProduct,
            'extras' => $extras,
            'substitutionGroups' => $substitutionGroups,
            'modalEstimatedTotal' => $modalEstimatedUnitPrice * max(1, (int) $this->modalQuantity),
            'availableTables' => $availableTables,
            'totalActiveUnits' => $totalActiveUnits,
            'splitSelectedUnits' => $splitSelectedUnits,
            'splitSelectedTotal' => $splitSelectedTotal,
            'splitRemainingTotal' => $splitRemainingTotal,
            'canTransferTable' => $order->status === 'open' && ! $order->isTakeaway() && ! $order->isSplitSubAccount(),
            'canSplitOrder' => $order->status === 'open' && $totalActiveUnits >= 2,
        ]);
    }
}
