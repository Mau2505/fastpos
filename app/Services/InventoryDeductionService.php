<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryDeductionService
{
    /**
     * Método puro que calcula los ingredientes que consume un OrderItem,
     * aplicando su receta base y modificadores (remove, swap, extra).
     *
     * @return array<int, float> Mapa [ingredient_id => quantity_to_deduct] solo con cantidades > 0
     */
    public function calculateItemConsumption(OrderItem $item): array
    {
        $item->loadMissing([
            'product.recipes.ingredient',
            'modifiers.originalIngredient',
            'modifiers.replacementIngredient',
        ]);

        $itemQty = max(1, (int) $item->quantity);

        /** @var array<int, float> $consumption */
        $consumption = [];

        /** @var array<int, float> $recipeByIngredient */
        $recipeByIngredient = [];

        // 1. Partir de la receta base multiplicada por la cantidad del ítem
        foreach ($item->product->recipes as $recipe) {
            $recipeQty = (float) $recipe->quantity;
            $recipeByIngredient[$recipe->ingredient_id] = $recipeQty;

            $consumption[$recipe->ingredient_id] = ($consumption[$recipe->ingredient_id] ?? 0.0)
                + ($recipeQty * $itemQty);
        }

        // 2. Aplicar modificadores (remove, swap, extra)
        foreach ($item->modifiers as $modifier) {
            if ($modifier->type === 'remove') {
                $originalId = $modifier->original_ingredient_id;
                if (! $originalId) {
                    continue;
                }

                $qtyPerUnit = $recipeByIngredient[$originalId] ?? (float) $modifier->quantity;
                $remaining = ($consumption[$originalId] ?? 0.0) - ($qtyPerUnit * $itemQty);
                $consumption[$originalId] = max(0.0, $remaining);
            } elseif ($modifier->type === 'swap') {
                $original = $modifier->originalIngredient;
                $replacement = $modifier->replacementIngredient;

                if (! $original || ! $replacement || ! $original->canSwapWith($replacement)) {
                    throw new InvalidArgumentException(
                        'Sustitución inválida: ambos ingredientes deben pertenecer al mismo grupo de sustitución.'
                    );
                }

                $qtyPerUnit = $recipeByIngredient[$original->id] ?? (float) $modifier->quantity;
                $swappedQty = $qtyPerUnit * $itemQty;

                $consumption[$original->id] = max(0.0, ($consumption[$original->id] ?? 0.0) - $swappedQty);
                $consumption[$replacement->id] = ($consumption[$replacement->id] ?? 0.0) + $swappedQty;
            } elseif ($modifier->type === 'extra') {
                $extraIngredientId = $modifier->replacement_ingredient_id;
                if (! $extraIngredientId) {
                    continue;
                }

                $extraQty = (float) $modifier->quantity * $itemQty;
                $consumption[$extraIngredientId] = ($consumption[$extraIngredientId] ?? 0.0) + $extraQty;
            }
        }

        // 3. Filtrar únicamente ingredientes con consumo positivo y redondear a 2 decimales
        $result = [];
        foreach ($consumption as $ingredientId => $qty) {
            $rounded = round($qty, 2);
            if ($rounded > 0) {
                $result[(int) $ingredientId] = $rounded;
            }
        }

        ksort($result);

        return $result;
    }

    /**
     * Envía los ítems pendientes de una orden a cocina, descuenta su inventario
     * de forma transaccional y guarda el snapshot de costo unitario de cada ítem.
     *
     * @return array<int, OrderItem> Ítems que acabaron de enviarse en esta comanda
     */
    public function sendPendingItemsToKitchen(Order $order): array
    {
        $hasPending = $order->items()
            ->where('status', 'pending')
            ->where('inventory_deducted', false)
            ->exists();

        if (! $hasPending) {
            return [];
        }

        return DB::transaction(function () use ($order): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $pendingItems = $lockedOrder->items()
                ->with('product')
                ->where('status', 'pending')
                ->where('inventory_deducted', false)
                ->lockForUpdate()
                ->get();

            if ($pendingItems->isEmpty()) {
                return [];
            }

            /** @var array<int, OrderItem> $sentItems */
            $sentItems = [];

            foreach ($pendingItems as $item) {
                $requiresKitchen = (bool) ($item->product?->requires_kitchen ?? true);
                $movementPrefix = $requiresKitchen ? 'Comanda Cocina' : 'Entrega Directa';

                $consumption = $this->calculateItemConsumption($item);
                $totalIngredientCost = 0.0;

                foreach ($consumption as $ingredientId => $qty) {
                    /** @var Ingredient $ingredient */
                    $ingredient = Ingredient::query()
                        ->where('id', $ingredientId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    // Acumular costo real según el unit_cost vigente del insumo
                    $totalIngredientCost += $qty * (float) $ingredient->unit_cost;

                    // Descontar del stock actual
                    $newStock = round((float) $ingredient->current_stock - $qty, 2);
                    $ingredient->current_stock = $newStock;
                    $ingredient->save();

                    // Registrar movimiento de salida vinculado al ítem exacto
                    InventoryMovement::create([
                        'ingredient_id' => $ingredient->id,
                        'type' => 'sale',
                        'quantity' => -$qty,
                        'stock_after' => $newStock,
                        'order_id' => $lockedOrder->id,
                        'order_item_id' => $item->id,
                        'reason' => "{$movementPrefix} - Orden #{$lockedOrder->id} ({$lockedOrder->table_name})",
                    ]);
                }

                $itemQty = max(1, (int) $item->quantity);
                $nextKitchenStatus = $requiresKitchen
                    ? 'queued'
                    : ($item->kitchen_status === 'delivered' ? 'delivered' : 'none');

                $item->forceFill([
                    'unit_cost_snapshot' => round($totalIngredientCost / $itemQty, 2),
                    'status' => 'sent',
                    'sent_to_kitchen' => $requiresKitchen,
                    'kitchen_status' => $nextKitchenStatus,
                    'sent_to_kitchen_at' => $requiresKitchen ? now() : null,
                    'inventory_deducted' => true,
                ])->save();

                if ($requiresKitchen) {
                    $sentItems[] = $item;
                }
            }

            return $sentItems;
        });
    }

    /**
     * Cancela un OrderItem gestionando devolución a inventario ('restock')
     * o reclasificación como merma ('waste') sin generar doble descuento.
     */
    public function cancelOrderItem(OrderItem $item, string $resolution, ?string $reason = null): void
    {
        if (! in_array($resolution, ['restock', 'waste'], true)) {
            throw new InvalidArgumentException("Resolución inválida '{$resolution}'. Solo se permite 'restock' o 'waste'.");
        }

        DB::transaction(function () use ($item, $resolution, $reason): void {
            /** @var OrderItem $lockedItem */
            $lockedItem = OrderItem::query()
                ->whereKey($item->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($lockedItem->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Si ya fue cancelado previamente, evitar doble reversión o reproceso
            if (in_array($lockedItem->status, ['cancelled_restocked', 'cancelled_wasted'], true)) {
                return;
            }

            $reasonLabel = trim((string) $reason) !== '' ? trim((string) $reason) : 'Sin motivo especificado';

            // Caso 1: Ítem aún pendiente (nunca se descontó de inventario)
            if ($lockedItem->status === 'pending' && ! $lockedItem->inventory_deducted) {
                $lockedItem->forceFill([
                    'status' => 'cancelled_restocked',
                    'cancellation_reason' => $reason,
                ])->save();

                $lockedOrder->recalculateTotals();
                $item->refresh();

                return;
            }

            // Caso 2: Ítem ya enviado a cocina (inventario ya descontado)
            if ($lockedItem->inventory_deducted && $lockedItem->status === 'sent') {
                $saleMovements = InventoryMovement::query()
                    ->where('order_item_id', $lockedItem->id)
                    ->where('type', 'sale')
                    ->orderBy('ingredient_id')
                    ->lockForUpdate()
                    ->get();

                if ($resolution === 'restock') {
                    // Devolver cantidades exactas al inventario y registrar movimientos de ajuste positivos
                    foreach ($saleMovements as $movement) {
                        $restoreQty = round(abs((float) $movement->quantity), 2);
                        if ($restoreQty <= 0) {
                            continue;
                        }

                        /** @var Ingredient $ingredient */
                        $ingredient = Ingredient::query()
                            ->where('id', $movement->ingredient_id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        $newStock = round((float) $ingredient->current_stock + $restoreQty, 2);
                        $ingredient->current_stock = $newStock;
                        $ingredient->save();

                        InventoryMovement::create([
                            'ingredient_id' => $ingredient->id,
                            'type' => 'adjustment',
                            'quantity' => $restoreQty,
                            'stock_after' => $newStock,
                            'order_id' => $lockedOrder->id,
                            'order_item_id' => $lockedItem->id,
                            'reason' => "Devolución sin preparar: {$reasonLabel}",
                        ]);
                    }

                    $lockedItem->status = 'cancelled_restocked';
                } else {
                    // Merma: NO se vuelve a descontar; se reclasifican los movimientos de 'sale' a 'waste'
                    foreach ($saleMovements as $movement) {
                        $movement->forceFill([
                            'type' => 'waste',
                            'reason' => "Merma por cancelación: {$reasonLabel}",
                        ])->save();
                    }

                    $lockedItem->status = 'cancelled_wasted';
                }

                $lockedItem->cancellation_reason = $reason;
                $lockedItem->save();
            }

            // Recalcular totales de la orden excluyendo ítems cancelados
            $lockedOrder->recalculateTotals();
            $item->refresh();
        });
    }

    /**
     * Anula toda una orden abierta: elimina ítems pendientes, cancela ítems en cocina
     * (devolviendo al stock o reclasificando como merma) y libera/elimina la orden.
     */
    public function cancelEntireOrder(Order $order, string $resolution = 'restock', ?string $reason = null): void
    {
        if (! in_array($resolution, ['restock', 'waste'], true)) {
            throw new InvalidArgumentException("Resolución inválida '{$resolution}'. Solo se permite 'restock' o 'waste'.");
        }

        DB::transaction(function () use ($order, $resolution, $reason): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'open') {
                throw new DomainException('Solo se pueden anular órdenes que estén abiertas.');
            }

            $activeItems = $lockedOrder->items()
                ->whereIn('status', ['pending', 'sent'])
                ->lockForUpdate()
                ->get();

            foreach ($activeItems as $item) {
                if ($item->status === 'pending' && ! $item->inventory_deducted) {
                    $item->delete();
                } elseif ($item->status === 'sent') {
                    $this->cancelOrderItem($item, $resolution, $reason);
                }
            }

            // Si no quedaron registros históricos en order_items, eliminar la orden fantasma
            if ($lockedOrder->items()->count() === 0) {
                $lockedOrder->delete();

                return;
            }

            // Si conserva ítems cancelados para auditoría/Kardex, marcar la orden como cancelled y liberar candado
            $lockedOrder->forceFill([
                'status' => 'cancelled',
                'subtotal' => 0,
                'total' => 0,
                'locked_by_user_id' => null,
                'locked_at' => null,
            ])->save();

            $order->refresh();
        });
    }

    /**
     * Registra una compra / entrada de stock para un insumo, actualizando opcionalmente
     * su costo unitario y dejando trazabilidad en inventory_movements.
     */
    public function registerPurchase(
        Ingredient $ingredient,
        float $quantity,
        ?float $newUnitCost = null,
        ?string $reason = null
    ): InventoryMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('La cantidad de compra debe ser mayor a cero.');
        }

        return DB::transaction(function () use ($ingredient, $quantity, $newUnitCost, $reason): InventoryMovement {
            /** @var Ingredient $lockedIngredient */
            $lockedIngredient = Ingredient::query()
                ->whereKey($ingredient->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $addedQty = round($quantity, 2);
            $newStock = round((float) $lockedIngredient->current_stock + $addedQty, 2);

            $lockedIngredient->current_stock = $newStock;

            if ($newUnitCost !== null && $newUnitCost > 0) {
                $lockedIngredient->unit_cost = round($newUnitCost, 2);
            }

            $lockedIngredient->save();

            $movement = InventoryMovement::create([
                'ingredient_id' => $lockedIngredient->id,
                'type' => 'purchase',
                'quantity' => $addedQty,
                'stock_after' => $newStock,
                'order_id' => null,
                'order_item_id' => null,
                'reason' => filled($reason) ? trim((string) $reason) : 'Compra / Entrada de stock',
            ]);

            $ingredient->refresh();

            return $movement;
        });
    }

    /**
     * Registra una merma manual (vencimiento, daño, caída, etc.) descontando del stock
     * sin dejarlo por debajo de cero y registrando el movimiento tipo 'waste'.
     */
    public function registerManualWaste(
        Ingredient $ingredient,
        float $quantity,
        string $reason
    ): InventoryMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('La cantidad de merma debe ser mayor a cero.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Debes indicar un motivo para registrar la merma manual.');
        }

        return DB::transaction(function () use ($ingredient, $quantity, $cleanReason): InventoryMovement {
            /** @var Ingredient $lockedIngredient */
            $lockedIngredient = Ingredient::query()
                ->whereKey($ingredient->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $wastedQty = round($quantity, 2);
            $newStock = max(0.0, round((float) $lockedIngredient->current_stock - $wastedQty, 2));

            $lockedIngredient->current_stock = $newStock;
            $lockedIngredient->save();

            $movement = InventoryMovement::create([
                'ingredient_id' => $lockedIngredient->id,
                'type' => 'waste',
                'quantity' => -$wastedQty,
                'stock_after' => $newStock,
                'order_id' => null,
                'order_item_id' => null,
                'reason' => "Merma manual: {$cleanReason}",
            ]);

            $ingredient->refresh();

            return $movement;
        });
    }

    /**
     * Compatibilidad para cobro directo: descuenta cualquier ítem aún pendiente
     * y marca la orden con inventory_deducted = true.
     */
    public function deductForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->inventory_deducted) {
                $this->sendPendingItemsToKitchen($lockedOrder);

                $lockedOrder->inventory_deducted = true;
                $lockedOrder->save();
                $order->inventory_deducted = true;
            }
        });
    }
}
