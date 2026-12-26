<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryDeductionService;
use Carbon\Carbon;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class InventoryDeductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Crea una orden con 1 Hamburguesa La Estiba:
     * SIN Tomate, CAMBIO Cheddar -> Mozzarella, EXTRA Tocineta (+40g).
     *
     * @return array{order: Order, item: OrderItem, ingredients: array<string, Ingredient>}
     */
    protected function createLaEstibaModifiedOrder(): array
    {
        $laEstiba = Product::where('name', 'Hamburguesa La Estiba')->firstOrFail();

        $ingredients = [
            'pan' => Ingredient::where('name', 'Pan Brioche')->firstOrFail(),
            'carne' => Ingredient::where('name', 'Carne Artesanal 150g')->firstOrFail(),
            'cheddar' => Ingredient::where('name', 'Queso Cheddar')->firstOrFail(),
            'mozzarella' => Ingredient::where('name', 'Queso Mozzarella')->firstOrFail(),
            'tomate' => Ingredient::where('name', 'Tomate (rodajas)')->firstOrFail(),
            'cebolla' => Ingredient::where('name', 'Cebolla Caramelizada')->firstOrFail(),
            'tocineta' => Ingredient::where('name', 'Tocineta Ahumada')->firstOrFail(),
        ];

        $lineTotal = (float) $laEstiba->price + (float) $ingredients['tocineta']->extra_price;

        $order = Order::create([
            'table_name' => 'Mesa 10',
            'status' => 'open',
            'subtotal' => $lineTotal,
            'total' => $lineTotal,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $laEstiba->id,
            'quantity' => 1,
            'unit_price' => $laEstiba->price,
            'modifiers_price' => $ingredients['tocineta']->extra_price,
            'line_total' => $lineTotal,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        // 1. SIN Tomate
        OrderItemModifier::create([
            'order_item_id' => $item->id,
            'type' => 'remove',
            'original_ingredient_id' => $ingredients['tomate']->id,
            'replacement_ingredient_id' => null,
            'quantity' => 40,
            'extra_price' => 0,
        ]);

        // 2. CAMBIO Queso Cheddar -> Queso Mozzarella (ambos grupo 'quesos')
        OrderItemModifier::create([
            'order_item_id' => $item->id,
            'type' => 'swap',
            'original_ingredient_id' => $ingredients['cheddar']->id,
            'replacement_ingredient_id' => $ingredients['mozzarella']->id,
            'quantity' => 2,
            'extra_price' => 0,
        ]);

        // 3. EXTRA Tocineta (+40g)
        OrderItemModifier::create([
            'order_item_id' => $item->id,
            'type' => 'extra',
            'original_ingredient_id' => null,
            'replacement_ingredient_id' => $ingredients['tocineta']->id,
            'quantity' => $ingredients['tocineta']->extra_quantity,
            'extra_price' => $ingredients['tocineta']->extra_price,
        ]);

        return [
            'order' => $order,
            'item' => $item,
            'ingredients' => $ingredients,
        ];
    }

    public function test_send_to_kitchen_deducts_exact_stock_saves_unit_cost_snapshot_and_is_idempotent(): void
    {
        ['order' => $order, 'item' => $item, 'ingredients' => $ing] = $this->createLaEstibaModifiedOrder();

        $service = app(InventoryDeductionService::class);
        $sentItems = $service->sendPendingItemsToKitchen($order);

        $this->assertCount(1, $sentItems);
        $this->assertSame($item->id, $sentItems[0]->id);

        $item->refresh();
        foreach ($ing as $ingredient) {
            $ingredient->refresh();
        }

        // Estado del ítem enviado
        $this->assertSame('sent', $item->status);
        $this->assertTrue($item->sent_to_kitchen);
        $this->assertTrue($item->inventory_deducted);

        // Costo exacto de receta + modificadores:
        // Pan (1*1200) + Carne (1*4500) + Mozzarella (2*1000) + Tocineta (80*45) + Cebolla (40*12) = 11780
        $this->assertEquals(11780.00, (float) $item->unit_cost_snapshot);

        // Verificaciones de stock exacto
        $this->assertEquals(1000.0, (float) $ing['tomate']->current_stock, 'Tomate NO debió descontarse');
        $this->assertEquals(30.0, (float) $ing['cheddar']->current_stock, 'Queso Cheddar NO debió descontarse');
        $this->assertEquals(18.0, (float) $ing['mozzarella']->current_stock, 'Mozzarella debió bajar en 2 und');
        $this->assertEquals(370.0, (float) $ing['tocineta']->current_stock, 'Tocineta debió bajar en 80g');
        $this->assertEquals(24.0, (float) $ing['pan']->current_stock, 'Pan debió bajar en 1 und');
        $this->assertEquals(11.0, (float) $ing['carne']->current_stock, 'Carne debió bajar en 1 und');
        $this->assertEquals(760.0, (float) $ing['cebolla']->current_stock, 'Cebolla debió bajar en 40g');

        // Movimientos enlazados al order_item_id exacto
        $this->assertSame(5, InventoryMovement::where('order_item_id', $item->id)->where('type', 'sale')->count());
        $this->assertDatabaseMissing('inventory_movements', ['order_item_id' => $item->id, 'ingredient_id' => $ing['tomate']->id]);
        $this->assertDatabaseMissing('inventory_movements', ['order_item_id' => $item->id, 'ingredient_id' => $ing['cheddar']->id]);

        // Idempotencia: enviar a cocina de nuevo NO descuenta doble
        $secondSend = $service->sendPendingItemsToKitchen($order);
        $this->assertCount(0, $secondSend);
        $this->assertSame(5, InventoryMovement::where('order_item_id', $item->id)->count());
        $this->assertEquals(18.0, (float) $ing['mozzarella']->fresh()->current_stock);
        $this->assertEquals(370.0, (float) $ing['tocineta']->fresh()->current_stock);
    }

    public function test_cancel_order_item_with_restock_returns_exact_stock_records_adjustments_and_zeros_order_total(): void
    {
        ['order' => $order, 'item' => $item, 'ingredients' => $ing] = $this->createLaEstibaModifiedOrder();

        $service = app(InventoryDeductionService::class);
        $service->sendPendingItemsToKitchen($order);

        // Cancelar con devolución al inventario (no se alcanzó a preparar)
        $service->cancelOrderItem($item, 'restock', 'Cliente cambió de opinión');

        $item->refresh();
        $order->refresh();
        foreach ($ing as $ingredient) {
            $ingredient->refresh();
        }

        $this->assertSame('cancelled_restocked', $item->status);
        $this->assertSame('Cliente cambió de opinión', $item->cancellation_reason);

        // Stock restaurado exactamente a los valores iniciales
        $this->assertEquals(20.0, (float) $ing['mozzarella']->current_stock);
        $this->assertEquals(450.0, (float) $ing['tocineta']->current_stock);
        $this->assertEquals(25.0, (float) $ing['pan']->current_stock);
        $this->assertEquals(12.0, (float) $ing['carne']->current_stock);
        $this->assertEquals(800.0, (float) $ing['cebolla']->current_stock);
        $this->assertEquals(1000.0, (float) $ing['tomate']->current_stock);
        $this->assertEquals(30.0, (float) $ing['cheddar']->current_stock);

        // 5 movimientos de ajuste positivos registrados
        $this->assertSame(5, InventoryMovement::where('order_item_id', $item->id)->where('type', 'adjustment')->count());
        $this->assertDatabaseHas('inventory_movements', [
            'order_item_id' => $item->id,
            'ingredient_id' => $ing['mozzarella']->id,
            'type' => 'adjustment',
            'quantity' => 2.00,
            'stock_after' => 20.00,
            'reason' => 'Devolución sin preparar: Cliente cambió de opinión',
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'order_item_id' => $item->id,
            'ingredient_id' => $ing['tocineta']->id,
            'type' => 'adjustment',
            'quantity' => 80.00,
            'stock_after' => 450.00,
            'reason' => 'Devolución sin preparar: Cliente cambió de opinión',
        ]);

        // Total de la orden recalculado en 0
        $this->assertEquals(0.0, (float) $order->subtotal);
        $this->assertEquals(0.0, (float) $order->total);
    }

    public function test_cancel_order_item_with_waste_reclassifies_movements_without_double_deduction_and_zeros_order_total(): void
    {
        ['order' => $order, 'item' => $item, 'ingredients' => $ing] = $this->createLaEstibaModifiedOrder();

        $service = app(InventoryDeductionService::class);
        $service->sendPendingItemsToKitchen($order);

        // Cancelar como merma (ya estaba cocinada)
        $service->cancelOrderItem($item, 'waste', 'Se cayó el plato en cocina');

        $item->refresh();
        $order->refresh();
        foreach ($ing as $ingredient) {
            $ingredient->refresh();
        }

        $this->assertSame('cancelled_wasted', $item->status);
        $this->assertSame('Se cayó el plato en cocina', $item->cancellation_reason);

        // Stock NO se descuenta doble ni se devuelve
        $this->assertEquals(18.0, (float) $ing['mozzarella']->current_stock);
        $this->assertEquals(370.0, (float) $ing['tocineta']->current_stock);
        $this->assertEquals(24.0, (float) $ing['pan']->current_stock);
        $this->assertEquals(11.0, (float) $ing['carne']->current_stock);
        $this->assertEquals(760.0, (float) $ing['cebolla']->current_stock);

        // Los 5 movimientos originales pasaron de 'sale' a 'waste' sin crear filas duplicadas
        $this->assertSame(0, InventoryMovement::where('order_item_id', $item->id)->where('type', 'sale')->count());
        $this->assertSame(5, InventoryMovement::where('order_item_id', $item->id)->where('type', 'waste')->count());
        $this->assertDatabaseHas('inventory_movements', [
            'order_item_id' => $item->id,
            'ingredient_id' => $ing['tocineta']->id,
            'type' => 'waste',
            'quantity' => -80.00,
            'stock_after' => 370.00,
            'reason' => 'Merma por cancelación: Se cayó el plato en cocina',
        ]);

        // Total de la orden recalculado en 0
        $this->assertEquals(0.0, (float) $order->subtotal);
        $this->assertEquals(0.0, (float) $order->total);
    }

    public function test_order_table_lock_lifecycle_and_three_minute_ttl_expiration(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 12, 0, 0));

        $userA = User::factory()->create(['name' => 'Mesero A']);
        $userB = User::factory()->create(['name' => 'Mesero B']);

        $order = Order::create([
            'table_name' => 'Mesa 7',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
        ]);

        // Inicialmente libre
        $this->assertFalse($order->isLockedFor($userA->id));
        $this->assertFalse($order->isLockedFor($userB->id));

        // Usuario A adquiere el bloqueo
        $this->assertTrue($order->acquireLock($userA->id));
        $this->assertFalse($order->isLockedFor($userA->id));
        $this->assertTrue($order->isLockedFor($userB->id));

        // Usuario B no puede adquirirlo mientras esté vigente
        $this->assertFalse($order->acquireLock($userB->id));

        // A los 2 minutos sigue bloqueado para B
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 12, 2, 0));
        $this->assertTrue($order->isLockedFor($userB->id));
        $this->assertFalse($order->acquireLock($userB->id));

        // Tras 3 minutos expira automáticamente y B puede adquirirlo
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 12, 3, 0));
        $this->assertFalse($order->isLockedFor($userB->id));
        $this->assertTrue($order->acquireLock($userB->id));
        $this->assertTrue($order->isLockedFor($userA->id));
        $this->assertFalse($order->isLockedFor($userB->id));

        // Usuario A no puede liberar el bloqueo que pertenece a B
        $order->releaseLock($userA->id);
        $this->assertTrue($order->isLockedFor($userA->id));

        // Usuario B libera su propio bloqueo
        $order->releaseLock($userB->id);
        $this->assertFalse($order->isLockedFor($userA->id));
        $this->assertNull($order->fresh()->locked_by_user_id);
        $this->assertNull($order->fresh()->locked_at);
    }

    public function test_blocks_swap_between_different_substitution_groups_and_rolls_back(): void
    {
        $laEstiba = Product::where('name', 'Hamburguesa La Estiba')->firstOrFail();
        $tomate = Ingredient::where('name', 'Tomate (rodajas)')->firstOrFail();
        $carne = Ingredient::where('name', 'Carne Artesanal 150g')->firstOrFail();
        $pan = Ingredient::where('name', 'Pan Brioche')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 3',
            'status' => 'open',
            'subtotal' => 24000,
            'total' => 24000,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $laEstiba->id,
            'quantity' => 1,
            'unit_price' => $laEstiba->price,
            'modifiers_price' => 0,
            'line_total' => $laEstiba->price,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        OrderItemModifier::create([
            'order_item_id' => $item->id,
            'type' => 'swap',
            'original_ingredient_id' => $tomate->id,
            'replacement_ingredient_id' => $carne->id,
            'quantity' => 40,
            'extra_price' => 0,
        ]);

        $this->expectException(InvalidArgumentException::class);

        try {
            app(InventoryDeductionService::class)->sendPendingItemsToKitchen($order);
        } finally {
            $this->assertSame('pending', $item->fresh()->status);
            $this->assertFalse($item->fresh()->inventory_deducted);
            $this->assertEquals(25.0, (float) $pan->fresh()->current_stock);
            $this->assertSame(0, InventoryMovement::where('order_item_id', $item->id)->count());
        }
    }
}
