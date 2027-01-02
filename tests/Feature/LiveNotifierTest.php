<?php

namespace Tests\Feature;

use App\Livewire\KitchenDisplay;
use App\Livewire\LiveNotifier;
use App\Livewire\PosTerminal;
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

class LiveNotifierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_sending_order_to_kitchen_creates_notification_and_notifies_cashier_with_toast_and_sound(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        // Montar LiveNotifier como Cajera ANTES del evento (no debe disparar nada viejo)
        $notifier = Livewire::actingAs($cajera)
            ->test(LiveNotifier::class)
            ->assertNotDispatched('pos-toast')
            ->assertNotDispatched('pos-sound');

        // Mesero 1 envía una orden a cocina desde Mesa 4
        $order = Order::create([
            'table_name' => 'Mesa 4',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $papas->id)
            ->call('sendToKitchen');

        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_sent',
            'title' => 'Orden a Cocina',
            'message' => 'Mesero 1 en Mesa 4 mandó orden a cocina',
            'actor_id' => $mesero->id,
        ]);

        // En el siguiente poll, Cajera recibe el toast y el sonido 'newOrder'
        $this->actingAs($cajera);
        $notifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_sent', title: 'Orden a Cocina', message: 'Mesero 1 en Mesa 4 mandó orden a cocina')
            ->assertDispatched('pos-sound', type: 'newOrder');
    }

    public function test_kitchen_marking_item_ready_records_order_ready_and_notifies_cashier(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 6',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $admin->id,
        ]);

        $item = OrderItem::create([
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

        $notifier = Livewire::actingAs($cajera)->test(LiveNotifier::class);

        // Admin en cocina confirma la orden como lista
        Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->call('markOrderReady', $order->id);

        $expectedMessage = "Mesa 6 • Orden #{$order->id} — Todos los platillos (1/1) listos para retirar.";

        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_ready',
            'title' => '¡Orden completa lista!',
            'message' => $expectedMessage,
            'actor_id' => $admin->id,
        ]);

        $this->actingAs($cajera);
        $notifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_ready', title: '¡Orden completa lista!', message: $expectedMessage)
            ->assertDispatched('pos-sound', type: 'orderReady');
    }

    public function test_cancelling_and_modifying_order_records_notifications_with_alert_sound(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();
        $gaseosa = Product::where('name', 'Gaseosa 400ml')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 2',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        $pos = Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $papas->id)
            ->call('selectProduct', $gaseosa->id)
            ->call('sendToKitchen')
            ->call('closeKitchenModal');

        $notifier = Livewire::actingAs($cajera)->test(LiveNotifier::class);

        // 1. Cambiar de mesa registra 'order_modified'
        $this->actingAs($admin);
        $pos->call('openTransferModal')
            ->call('transferTable', 9);

        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_modified',
            'title' => 'Pedido Modificado',
            'actor_id' => $admin->id,
        ]);

        $this->actingAs($cajera);
        $notifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_modified')
            ->assertDispatched('pos-sound', type: 'alert');

        // 2. Cancelar ítem en cocina registra 'order_cancelled'
        $sentItem = OrderItem::where('order_id', $order->id)->where('product_id', $papas->id)->firstOrFail();
        $this->actingAs($admin);
        $pos->call('requestRemoveItem', $sentItem->id)
            ->set('cancellationReason', 'Cliente cambió de opinión')
            ->call('resolveItemCancellation', 'restock');

        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_cancelled',
            'title' => 'Cancelación',
            'actor_id' => $admin->id,
        ]);

        $this->actingAs($cajera);
        $notifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_cancelled')
            ->assertDispatched('pos-sound', type: 'alert');
    }

    public function test_user_does_not_receive_floating_notifications_for_their_own_actions(): void
    {
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $notifier = Livewire::actingAs($cajera)->test(LiveNotifier::class);

        $order = Order::create([
            'table_name' => 'Mesa 3',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $cajera->id,
        ]);

        // La propia Cajera manda orden a cocina
        Livewire::actingAs($cajera)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $papas->id)
            ->call('sendToKitchen');

        $this->assertSame(1, PosNotification::where('actor_id', $cajera->id)->count());

        // Cajera NO debe recibir toast ni sonido por su propia acción
        $notifier->call('checkNotifications')
            ->assertNotDispatched('pos-toast')
            ->assertNotDispatched('pos-sound');
    }

    public function test_charging_table_records_order_paid_and_notifies_waiter_and_admin_with_sound(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        app(CashShiftService::class)->openShift($cajera->id, 100000);

        $order = Order::create([
            'table_name' => 'Mesa 5',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        // Montar LiveNotifier para Mesero 1 y Dueña Admin antes del cobro
        $waiterNotifier = Livewire::actingAs($mesero)->test(LiveNotifier::class);
        $adminNotifier = Livewire::actingAs($admin)->test(LiveNotifier::class);

        // Cajera cobra Mesa 5 en Efectivo
        Livewire::actingAs($cajera)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $papas->id)
            ->call('openCheckoutModal')
            ->set('paymentMethod', 'Efectivo')
            ->set('cashReceived', '10000')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true);

        // Debe registrarse la notificación 'order_paid'
        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_paid',
            'title' => 'Mesa Cobrada',
            'message' => 'Cajera cobró Mesa 5',
            'actor_id' => $cajera->id,
        ]);

        // Mesero 1 recibe el toast 'order_paid' con sound 'orderPaid'
        $this->actingAs($mesero);
        $waiterNotifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_paid', title: 'Mesa Cobrada', message: 'Cajera cobró Mesa 5', sound: 'orderPaid')
            ->assertDispatched('pos-sound', type: 'orderPaid');

        // Dueña Admin también recibe el toast y sonido del cobro realizado por Cajera
        $this->actingAs($admin);
        $adminNotifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_paid', title: 'Mesa Cobrada', message: 'Cajera cobró Mesa 5', sound: 'orderPaid')
            ->assertDispatched('pos-sound', type: 'orderPaid');
    }

    public function test_charging_takeaway_order_records_order_paid_and_notifies_waiter_with_sound(): void
    {
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $agua = Product::where('name', 'Agua 600ml')->firstOrFail();

        app(CashShiftService::class)->openShift($cajera->id, 100000);

        $order = Order::create([
            'table_name' => 'Para Llevar #7',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        // Montar LiveNotifier para Mesero 1 antes del cobro
        $waiterNotifier = Livewire::actingAs($mesero)->test(LiveNotifier::class);

        // Cajera cobra el pedido Para Llevar
        Livewire::actingAs($cajera)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $agua->id)
            ->call('openCheckoutModal')
            ->set('paymentMethod', 'Efectivo')
            ->set('cashReceived', '5000')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true);

        $expectedMessage = "Cajera cobró pedido Para Llevar (#{$order->id}) — Ya puede entregar";

        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_paid',
            'title' => 'Para Llevar Cobrado',
            'message' => $expectedMessage,
            'actor_id' => $cajera->id,
        ]);

        // Mesero 1 recibe el toast y sonido 'orderPaid'
        $this->actingAs($mesero);
        $waiterNotifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_paid', title: 'Para Llevar Cobrado', message: $expectedMessage, sound: 'orderPaid')
            ->assertDispatched('pos-sound', type: 'orderPaid');
    }
}
