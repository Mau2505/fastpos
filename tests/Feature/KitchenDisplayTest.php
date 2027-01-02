<?php

namespace Tests\Feature;

use App\Livewire\KitchenDisplay;
use App\Livewire\PosTerminal;
use App\Livewire\TableMap;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryDeductionService;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KitchenDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_send_pending_items_to_kitchen_sets_queued_status_and_timestamp(): void
    {
        $laEstiba = Product::where('name', 'Hamburguesa La Estiba')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 10',
            'status' => 'open',
            'subtotal' => 24000,
            'total' => 24000,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $laEstiba->id,
            'quantity' => 1,
            'unit_price' => 24000,
            'modifiers_price' => 0,
            'line_total' => 24000,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        $this->assertNull($item->sent_to_kitchen_at);

        app(InventoryDeductionService::class)->sendPendingItemsToKitchen($order);

        $item->refresh();
        $this->assertSame('sent', $item->status);
        $this->assertSame('queued', $item->kitchen_status);
        $this->assertNotNull($item->sent_to_kitchen_at);
        $this->assertNull($item->kitchen_ready_at);
    }

    public function test_kitchen_display_shows_only_sent_items_and_excludes_pending_and_cancelled(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $laEstiba = Product::where('name', 'Hamburguesa La Estiba')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();
        $gaseosa = Product::where('name', 'Gaseosa 400ml')->firstOrFail();
        $tomate = Ingredient::where('name', 'Tomate (rodajas)')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 6',
            'status' => 'open',
            'subtotal' => 35500,
            'total' => 35500,
            'user_id' => $mesero->id,
        ]);

        // 1. Ítem enviado a cocina (debe verse en KDS con modificador y nota)
        $sentItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $laEstiba->id,
            'quantity' => 2,
            'unit_price' => 24000,
            'modifiers_price' => 0,
            'line_total' => 48000,
            'notes' => 'Término tres cuartos',
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        OrderItemModifier::create([
            'order_item_id' => $sentItem->id,
            'type' => 'remove',
            'original_ingredient_id' => $tomate->id,
            'quantity' => 40,
            'extra_price' => 0,
        ]);

        // 2. Ítem enviado y luego cancelado (NO debe verse en KDS)
        $cancelledItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $papas->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 7000,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        $service = app(InventoryDeductionService::class);
        $service->sendPendingItemsToKitchen($order);
        $service->cancelOrderItem($cancelledItem, 'restock', 'Error');

        // 3. Ítem todavía 'pending' sin enviar a cocina (NO debe verse en KDS)
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $gaseosa->id,
            'quantity' => 1,
            'unit_price' => 4500,
            'modifiers_price' => 0,
            'line_total' => 4500,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        // Ruta /cocina accesible para cocina/admin (bloqueada para mesero)
        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();

        $this->actingAs($cocina)
            ->get(route('kitchen.display'))
            ->assertOk()
            ->assertSee('Mesa 6')
            ->assertSee('Hamburguesa La Estiba')
            ->assertSee('SIN Tomate (rodajas)')
            ->assertSee('Término tres cuartos')
            ->assertDontSee('Porción de Papas')
            ->assertDontSee('Gaseosa 400ml');
    }

    public function test_marking_order_ready_updates_items_and_removes_from_active_queue(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $perro = Product::where('name', 'Perro Especial')->firstOrFail();

        // Orden "Para Llevar" ya pagada recientemente (últimas 2h) debe seguir apareciendo en KDS hasta marcarse lista
        $order = Order::create([
            'table_name' => 'Para Llevar #1',
            'status' => 'paid',
            'subtotal' => 15000,
            'total' => 15000,
            'payment_method' => 'Nequi',
            'paid_at' => now()->subMinutes(5),
            'user_id' => $admin->id,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $perro->id,
            'quantity' => 1,
            'unit_price' => 15000,
            'modifiers_price' => 0,
            'line_total' => 15000,
            'status' => 'sent',
            'sent_to_kitchen' => true,
            'kitchen_status' => 'queued',
            'sent_to_kitchen_at' => now()->subMinutes(5),
            'inventory_deducted' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->assertSee('Para Llevar #1')
            ->assertSee('Perro Especial')
            ->call('toggleItemStatus', $item->id)
            ->assertSee('Preparando...')
            ->call('markOrderReady', $order->id)
            ->assertDispatched('kitchen-updated')
            ->assertDontSee('Marcar Comanda Lista')
            ->assertSee('Cocina al día');

        $item->refresh();
        $this->assertSame('ready', $item->kitchen_status);
        $this->assertNotNull($item->kitchen_ready_at);
    }

    public function test_undo_order_ready_returns_items_to_queued_in_active_queue(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $salchipapa = Product::where('name', 'Salchipapa Ranchera')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 4',
            'status' => 'open',
            'subtotal' => 22000,
            'total' => 22000,
            'user_id' => $admin->id,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $salchipapa->id,
            'quantity' => 1,
            'unit_price' => 22000,
            'modifiers_price' => 0,
            'line_total' => 22000,
            'status' => 'sent',
            'sent_to_kitchen' => true,
            'kitchen_status' => 'ready',
            'sent_to_kitchen_at' => now()->subMinutes(10),
            'kitchen_ready_at' => now()->subMinute(),
            'inventory_deducted' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->call('setViewMode', 'completed')
            ->assertSee('Mesa 4')
            ->assertSee('Deshacer / Volver a cocina')
            ->call('undoOrderReady', $order->id)
            ->assertDispatched('kitchen-updated')
            ->call('setViewMode', 'active')
            ->assertSee('Mesa 4')
            ->assertSee('Salchipapa Ranchera');

        $item->refresh();
        $this->assertSame('queued', $item->kitchen_status);
        $this->assertNull($item->kitchen_ready_at);
    }

    public function test_kitchen_display_dispatches_new_order_sound_only_for_new_queued_items_after_mount(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 7',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $admin->id,
        ]);

        // Al montar vacío NO debe disparar sonido
        $kds = Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->assertNotDispatched('pos-sound');

        // Entra un nuevo ítem en cola ('queued') desde otra terminal -> en el siguiente refresh suena 'newOrder'
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $papas->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 7000,
            'status' => 'sent',
            'sent_to_kitchen' => true,
            'kitchen_status' => 'queued',
            'sent_to_kitchen_at' => now(),
            'inventory_deducted' => true,
        ]);

        $kds->call('$refresh')
            ->assertDispatched('pos-sound', type: 'newOrder');
    }

    public function test_table_map_dispatches_order_ready_sound_and_pos_terminal_dispatches_sent_sound(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 8',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        // 1. Al enviar a cocina en PosTerminal, dispara sonido 'sent'
        Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $papas->id)
            ->call('sendToKitchen')
            ->assertDispatched('pos-sound', type: 'sent');

        // 2. TableMap al montar NO dispara sonido
        $tableMap = Livewire::actingAs($mesero)
            ->test(TableMap::class)
            ->assertNotDispatched('pos-sound');

        // 3. Cocina marca el pedido como 'ready' -> en el siguiente poll de TableMap suena 'orderReady'
        Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->call('markOrderReady', $order->id);

        $tableMap->call('$refresh')
            ->assertDispatched('pos-sound', type: 'orderReady');
    }
}
