<?php

namespace Tests\Feature;

use App\Livewire\InventoryDashboard;
use App\Livewire\PosTerminal;
use App\Livewire\TableMap;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CashShiftService;
use App\Services\InventoryDeductionService;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_table_lock_prevents_other_user_and_allows_admin_force_unlock(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 4',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $mesero->id,
        ]);

        // Mesero 1 adquiere el candado al abrir la mesa
        $order->acquireLock($mesero->id);

        // Cajero Admin ve el candado y el botón de forzar desbloqueo en TableMap
        Livewire::actingAs($admin)
            ->test(TableMap::class)
            ->assertSee('Editando: Mesero 1')
            ->assertSee('Forzar desbloqueo');

        // Si Cajero Admin intenta entrar directo a /pos/{order}, es redirigido a / con alerta
        $this->actingAs($admin)
            ->get(route('pos.terminal', $order))
            ->assertRedirect(route('pos.tables'));

        // Cajero Admin fuerza el desbloqueo y libera la mesa
        Livewire::actingAs($admin)
            ->test(TableMap::class)
            ->call('forceUnlock', $order->id)
            ->assertSee('Bloqueo liberado');

        $this->assertFalse($order->fresh()->isLockedFor($admin->id));
    }

    public function test_pos_terminal_kitchen_send_cancellation_and_checkout_safety_net(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $papasProduct = Product::where('name', 'Porción de Papas')->firstOrFail();
        $gaseosaProduct = Product::where('name', 'Gaseosa 400ml')->firstOrFail();

        $papasIng = Ingredient::where('name', 'Papas a la Francesa')->firstOrFail();
        $gaseosaIng = Ingredient::where('name', 'Gaseosa 400ml')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 8',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $order]);

        // 1. Agregar Porción de Papas (pending) y enviar a cocina
        $component->call('selectProduct', $papasProduct->id)
            ->call('sendToKitchen')
            ->assertSet('showKitchenModal', true)
            ->assertDispatched('inventory-updated');

        $this->assertEquals(2800.0, (float) $papasIng->fresh()->current_stock);

        // 2. Enviar de nuevo sin ítems pendientes muestra aviso suave
        $component->call('closeKitchenModal')
            ->call('sendToKitchen')
            ->assertSet('showKitchenModal', false)
            ->assertSee('No hay platillos nuevos por enviar a cocina.');

        // 3. Cancelar el ítem 'sent' abre modal; resolver como 'restock' devuelve 200g
        $sentItem = OrderItem::where('order_id', $order->id)->firstOrFail();

        $component->call('requestRemoveItem', $sentItem->id)
            ->assertSet('showCancelModal', true)
            ->set('cancellationReason', 'Pedido equivocado')
            ->call('resolveItemCancellation', 'restock')
            ->assertSet('showCancelModal', false)
            ->assertDispatched('inventory-updated');

        $this->assertEquals(3000.0, (float) $papasIng->fresh()->current_stock);
        $this->assertSame('cancelled_restocked', $sentItem->fresh()->status);
        $this->assertEquals(0.0, (float) $order->fresh()->total);

        // 4. Abrir turno de caja, agregar Gaseosa (queda pending) y cobrar directo -> red de seguridad descuenta stock y libera lock
        app(CashShiftService::class)->openShift($admin->id, 100000);

        $component->call('selectProduct', $gaseosaProduct->id)
            ->call('openCheckoutModal')
            ->set('paymentMethod', 'Nequi')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true)
            ->assertDispatched('inventory-updated');

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNull($order->fresh()->locked_by_user_id);
        $this->assertEquals(23.0, (float) $gaseosaIng->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_movements', [
            'order_id' => $order->id,
            'ingredient_id' => $gaseosaIng->id,
            'type' => 'sale',
            'quantity' => -1.00,
            'stock_after' => 23.00,
        ]);
    }

    public function test_register_purchase_adds_stock_updates_unit_cost_and_creates_purchase_movement(): void
    {
        $carne = Ingredient::where('name', 'Carne Artesanal 150g')->firstOrFail();

        $movement = app(InventoryDeductionService::class)->registerPurchase(
            $carne,
            20,
            4800,
            'Compra carnicería #55'
        );

        $carne->refresh();

        $this->assertEquals(32.0, (float) $carne->current_stock);
        $this->assertEquals(4800.0, (float) $carne->unit_cost);
        $this->assertSame('purchase', $movement->type);
        $this->assertDatabaseHas('inventory_movements', [
            'id' => $movement->id,
            'ingredient_id' => $carne->id,
            'type' => 'purchase',
            'quantity' => 20.00,
            'stock_after' => 32.00,
            'reason' => 'Compra carnicería #55',
        ]);
    }

    public function test_register_manual_waste_subtracts_stock_and_creates_waste_movement(): void
    {
        $lechuga = Ingredient::where('name', 'Lechuga Fresca')->firstOrFail();

        $movement = app(InventoryDeductionService::class)->registerManualWaste(
            $lechuga,
            150,
            'Hojas marchitas'
        );

        $lechuga->refresh();

        $this->assertEquals(450.0, (float) $lechuga->current_stock);
        $this->assertSame('waste', $movement->type);
        $this->assertDatabaseHas('inventory_movements', [
            'id' => $movement->id,
            'ingredient_id' => $lechuga->id,
            'type' => 'waste',
            'quantity' => -150.00,
            'stock_after' => 450.00,
            'reason' => 'Merma manual: Hojas marchitas',
        ]);
    }

    public function test_waiter_cannot_checkout_order_in_pos_terminal_and_inventory_link_is_hidden(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $papasProduct = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 6',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $mesero->id,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $papasProduct->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 7000,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        // En el layout principal, Mesero 1 no ve el enlace a Inventario y Alertas
        $this->actingAs($mesero)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertDontSee('Inventario y Alertas');

        // En PosTerminal, Mesero 1 no ve "Cobrar Mesa" y está bloqueado en los métodos PHP
        Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->assertDontSee('Cobrar Mesa')
            ->call('openCheckoutModal')
            ->assertSet('showCheckoutModal', false)
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', false)
            ->assertSee('Solo el Cajero Admin puede cobrar una mesa.');

        $this->assertSame('open', $order->fresh()->status);
    }

    public function test_inventory_dashboard_renders_financial_kpis_and_kardex_filters(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(InventoryDashboard::class)
            ->assertSee('Ventas de Hoy')
            ->assertSee('Costo de Insumos (Hoy)')
            ->assertSee('Ganancia Bruta Est.')
            ->assertSee('Pérdida en Mermas (Hoy)')
            ->assertSee('Kardex');
    }

    public function test_pos_terminal_smart_kitchen_button_states_reprint_and_safe_polling(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $papasProduct = Product::where('name', 'Porción de Papas')->firstOrFail();
        $papasIng = Ingredient::where('name', 'Papas a la Francesa')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 12',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        // 1. Orden vacía: botón deshabilitado y polling activo
        $component = Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $order])
            ->assertSee('wire:poll.5s', false)
            ->assertDontSee('Todo en cocina')
            ->assertDontSee('Reimprimir');

        // 2. Agregar 1 producto pendiente: muestra "Enviar a Cocina (1)"
        $component->call('selectProduct', $papasProduct->id)
            ->assertSee('Enviar a Cocina (1)');

        // 3. Enviar a cocina: descuenta 200g, abre comanda y pausa polling
        $component->call('sendToKitchen')
            ->assertSet('showKitchenModal', true)
            ->assertDontSee('wire:poll.5s', false);

        $this->assertEquals(2800.0, (float) $papasIng->fresh()->current_stock);
        $this->assertSame(1, InventoryMovement::where('order_id', $order->id)->count());

        // 4. Cerrar comanda: muestra "Todo en cocina", "Reimprimir" y reactiva polling
        $component->call('closeKitchenModal')
            ->assertSee('Todo en cocina')
            ->assertSee('Reimprimir')
            ->assertSee('wire:poll.5s', false);

        // 5. Reimprimir abre comanda con ítems 'sent' SIN descontar inventario de nuevo
        $component->call('reprintKitchenTicket')
            ->assertSet('showKitchenModal', true)
            ->assertSee('COMANDA COCINA')
            ->assertSee('Porción de Papas')
            ->assertDontSee('wire:poll.5s', false);

        $this->assertEquals(2800.0, (float) $papasIng->fresh()->current_stock);
        $this->assertSame(1, InventoryMovement::where('order_id', $order->id)->count());
    }
}
