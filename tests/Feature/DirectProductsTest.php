<?php

namespace Tests\Feature;

use App\Livewire\KitchenDisplay;
use App\Livewire\MenuManager;
use App\Livewire\PosTerminal;
use App\Livewire\TableMap;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosNotification;
use App\Models\Product;
use App\Models\User;
use App\Services\CashShiftService;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DirectProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_direct_product_created_with_requires_kitchen_false_can_be_charged_directly_and_deducts_inventory(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $bebidasCat = Category::where('name', 'Bebidas')->firstOrFail();
        $aguaIng = Ingredient::where('name', 'Agua 600ml')->firstOrFail();

        // 1. Crear producto directo desde MenuManager con productRequiresKitchen = false
        Livewire::actingAs($admin)
            ->test(MenuManager::class)
            ->call('openProductModal')
            ->set('productName', 'Agua con Gas 500ml')
            ->set('productCategoryId', $bebidasCat->id)
            ->set('productPrice', '4000')
            ->set('productIsActive', true)
            ->set('productRequiresKitchen', false)
            ->set('recipeRows', [
                ['ingredient_id' => (string) $aguaIng->id, 'quantity' => '1', 'is_removable' => false],
            ])
            ->call('saveProduct')
            ->assertHasNoErrors();

        $directProduct = Product::where('name', 'Agua con Gas 500ml')->firstOrFail();
        $this->assertFalse($directProduct->requires_kitchen);

        // En /carta se muestra con badge Directo
        $this->actingAs($admin)
            ->get(route('menu.catalog'))
            ->assertOk()
            ->assertSee('Agua con Gas 500ml')
            ->assertSee('Directo');

        // 2. Agregar a una orden y cobrar directamente sin pasar por cocina
        app(CashShiftService::class)->openShift($admin->id, 100000);

        $order = Order::create([
            'table_name' => 'Mesa 2',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $directProduct->id)
            ->call('openCheckoutModal')
            ->assertSet('keepTableOccupied', false)
            ->set('paymentMethod', 'Efectivo')
            ->set('cashReceived', '5000')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true);

        $order->refresh();
        $item = OrderItem::where('order_id', $order->id)->firstOrFail();

        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->table_released_at);
        $this->assertSame('none', $item->kitchen_status);
        $this->assertFalse($item->sent_to_kitchen);
        $this->assertTrue($item->inventory_deducted);
        // Stock de Agua 600ml descontado: 30 - 1 = 29
        $this->assertEquals(29.0, (float) $aguaIng->fresh()->current_stock);
    }

    public function test_order_with_only_direct_products_does_not_appear_in_kitchen_or_create_order_sent_notification(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $agua = Product::where('name', 'Agua 600ml')->firstOrFail();
        $this->assertFalse($agua->requires_kitchen);

        $kds = Livewire::actingAs($admin)->test(KitchenDisplay::class);

        $order = Order::create([
            'table_name' => 'Mesa 3',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        // Agregar solo Agua 600ml y presionar Enviar a Cocina
        Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $agua->id)
            ->call('sendToKitchen')
            ->assertSet('showKitchenModal', false);

        // NO se debe generar notificación 'order_sent' para cocina
        $this->assertDatabaseMissing('pos_notifications', [
            'type' => 'order_sent',
        ]);

        // En KitchenDisplay NO aparece la orden ni dispara sonido 'newOrder'
        $kds->call('$refresh')
            ->assertDontSee('Mesa 3')
            ->assertDontSee('Agua 600ml')
            ->assertNotDispatched('pos-sound');
    }

    public function test_mixed_order_shows_only_kitchen_product_in_kitchen_display_while_deducting_both(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();
        $gaseosa = Product::where('name', 'Gaseosa 400ml')->firstOrFail();
        $papasIng = Ingredient::where('name', 'Papas a la Francesa')->firstOrFail();
        $gaseosaIng = Ingredient::where('name', 'Gaseosa 400ml')->firstOrFail();

        $this->assertTrue($papas->requires_kitchen);
        $this->assertFalse($gaseosa->requires_kitchen);

        $order = Order::create([
            'table_name' => 'Mesa 9',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $papas->id)
            ->call('selectProduct', $gaseosa->id)
            ->call('sendToKitchen')
            ->assertSet('showKitchenModal', true);

        // Ambos descontaron inventario correctamente
        $this->assertEquals(2800.0, (float) $papasIng->fresh()->current_stock);
        $this->assertEquals(23.0, (float) $gaseosaIng->fresh()->current_stock);

        $papasItem = OrderItem::where('order_id', $order->id)->where('product_id', $papas->id)->firstOrFail();
        $gaseosaItem = OrderItem::where('order_id', $order->id)->where('product_id', $gaseosa->id)->firstOrFail();

        $this->assertSame('queued', $papasItem->kitchen_status);
        $this->assertSame('none', $gaseosaItem->kitchen_status);

        // Sí generó notificación 'order_sent' por el plato de cocina
        $this->assertSame(1, PosNotification::where('type', 'order_sent')->count());

        // En KitchenDisplay aparece ÚNICAMENTE Porción de Papas y NO Gaseosa 400ml
        Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->assertSee('Mesa 9')
            ->assertSee('Porción de Papas')
            ->assertDontSee('Gaseosa 400ml');
    }

    public function test_takeaway_order_with_only_direct_product_hides_send_to_kitchen_and_uses_takeaway_labels_for_cashier(): void
    {
        $cajero = User::where('email', 'cajera@pos.local')->firstOrFail();
        $agua = Product::where('name', 'Agua 600ml')->firstOrFail();
        $aguaIng = Ingredient::where('name', 'Agua 600ml')->firstOrFail();

        app(CashShiftService::class)->openShift($cajero->id, 100000);

        $order = Order::create([
            'table_name' => 'Para Llevar #1',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $cajero->id,
        ]);

        $component = Livewire::actingAs($cajero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $agua->id)
            ->assertDontSee('Enviar a Cocina')
            ->assertDontSee('Cobrar Mesa')
            ->assertDontSee('Cambiar Mesa')
            ->assertSee('Entrega directa — No requiere cocina')
            ->assertSee('Cobrar Para Llevar');

        // Guarda en sendToKitchen: no hace nada si $pendingKitchenCount === 0
        $component->call('sendToKitchen')
            ->assertSet('showKitchenModal', false);

        // Abrir modal de cobro: título dinámico y sin switch "Mantener mesa ocupada"
        $component->call('openCheckoutModal')
            ->assertSet('showCheckoutModal', true)
            ->assertSet('keepTableOccupied', false)
            ->assertSee('Cobrar Pedido Para Llevar')
            ->assertDontSee('Mantener mesa ocupada')
            ->set('paymentMethod', 'Efectivo')
            ->set('cashReceived', '5000')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true);

        $order->refresh();
        $item = OrderItem::where('order_id', $order->id)->firstOrFail();

        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->table_released_at);
        $this->assertSame('sent', $item->status);
        $this->assertSame('none', $item->kitchen_status);
        $this->assertTrue($item->inventory_deducted);
        $this->assertEquals(29.0, (float) $aguaIng->fresh()->current_stock);

        // No debe aparecer en KitchenDisplay
        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();
        Livewire::actingAs($cocina)
            ->test(KitchenDisplay::class)
            ->assertDontSee('Para Llevar #1')
            ->assertDontSee('Agua 600ml');
    }

    public function test_waiter_can_confirm_direct_takeaway_order_and_notify_cashier_without_sending_to_kitchen(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $cajero = User::where('email', 'cajera@pos.local')->firstOrFail();
        $agua = Product::where('name', 'Agua 600ml')->firstOrFail();
        $aguaIng = Ingredient::where('name', 'Agua 600ml')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Para Llevar #2',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $agua->id)
            ->assertDontSee('Enviar a Cocina')
            ->assertDontSee('Cobrar Mesa')
            ->assertSee('Confirmar y Avisar a Caja')
            ->call('confirmDirectOrder')
            ->assertSet('showKitchenModal', false)
            ->assertDispatched('inventory-updated')
            ->assertSee('Pedido directo listo para caja');

        $item = OrderItem::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('sent', $item->status);
        $this->assertSame('none', $item->kitchen_status);
        $this->assertFalse($item->sent_to_kitchen);
        $this->assertTrue($item->inventory_deducted);
        $this->assertEquals(29.0, (float) $aguaIng->fresh()->current_stock);

        // No debe aparecer en KitchenDisplay
        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();
        Livewire::actingAs($cocina)
            ->test(KitchenDisplay::class)
            ->assertDontSee('Para Llevar #2')
            ->assertDontSee('Agua 600ml');

        // Debe haber notificación para caja ('order_modified' / 'Pedido Directo') y NO 'order_sent'
        $this->assertDatabaseMissing('pos_notifications', [
            'type' => 'order_sent',
        ]);

        $notification = PosNotification::where('type', 'order_modified')->latest('id')->first();
        $this->assertNotNull($notification);
        $this->assertSame('Pedido Directo', $notification->title);
        $this->assertStringContainsString($mesero->name, $notification->message);
        $this->assertStringContainsString('Para Llevar #2', $notification->message);
        $this->assertStringContainsString('listo para caja', $notification->message);
        $this->assertSame($mesero->id, $notification->actor_id);
    }

    public function test_direct_item_in_paid_unreleased_table_shows_por_entregar_never_en_cocina_and_can_be_marked_delivered(): void
    {
        $cajero = User::where('email', 'cajera@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $agua = Product::where('name', 'Agua 600ml')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 4',
            'status' => 'paid',
            'subtotal' => 3500,
            'total' => 3500,
            'payment_method' => 'Efectivo',
            'inventory_deducted' => true,
            'user_id' => $cajero->id,
            'paid_at' => now(),
            'table_released_at' => null,
        ]);

        $directItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $agua->id,
            'quantity' => 1,
            'unit_price' => 3500,
            'modifiers_price' => 0,
            'line_total' => 3500,
            'status' => 'sent',
            'sent_to_kitchen' => false,
            'kitchen_status' => 'none',
            'inventory_deducted' => true,
        ]);

        // 1. En TableMap (tarjeta + modal de mesa pagada): JAMÁS muestra "En cocina", muestra "Por entregar"
        $tableMap = Livewire::actingAs($mesero)
            ->test(TableMap::class)
            ->assertSee('1 por entregar')
            ->assertDontSee('En cocina')
            ->call('openPaidTableModal', $order->id)
            ->assertSee('Por entregar')
            ->assertSee('Entregar')
            ->assertDontSee('En cocina');

        // 2. Mesero marca el ítem directo como entregado -> kitchen_status = 'delivered' y UI muestra "Entregado" / "Todo entregado"
        $tableMap->call('markItemDelivered', $directItem->id)
            ->assertSee('Entregado')
            ->assertSee('Todo entregado');

        $this->assertSame('delivered', $directItem->fresh()->kitchen_status);
    }

    public function test_ready_kitchen_item_can_be_marked_delivered_by_cashier_or_waiter(): void
    {
        $cajero = User::where('email', 'cajera@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 7',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $cajero->id,
        ]);

        $kitchenItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $papas->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 7000,
            'status' => 'sent',
            'sent_to_kitchen' => true,
            'kitchen_status' => 'ready',
            'sent_to_kitchen_at' => now()->subMinutes(5),
            'kitchen_ready_at' => now(),
            'inventory_deducted' => true,
        ]);

        Livewire::actingAs($cajero)
            ->test(PosTerminal::class, ['order' => $order])
            ->assertSee('Listo')
            ->assertSee('Entregar')
            ->call('markItemDelivered', $kitchenItem->id)
            ->assertSee('Entregado');

        $this->assertSame('delivered', $kitchenItem->fresh()->kitchen_status);
    }
}
