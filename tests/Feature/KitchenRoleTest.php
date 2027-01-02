<?php

namespace Tests\Feature;

use App\Livewire\KitchenDisplay;
use App\Livewire\LiveNotifier;
use App\Livewire\PinLogin;
use App\Livewire\TableMap;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosNotification;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FastFoodSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class KitchenRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_user_logs_in_via_pin_and_password_and_redirects_directly_to_cocina(): void
    {
        $this->seed(DatabaseSeeder::class);

        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();
        $this->assertTrue($cocina->isKitchen());

        // 1. Inicio Rápido por PIN (4444) -> redirige directo a /cocina con welcome_toast
        Livewire::test(PinLogin::class)
            ->call('selectUser', $cocina->id)
            ->call('appendDigit', '4')
            ->call('appendDigit', '4')
            ->call('appendDigit', '4')
            ->call('appendDigit', '4')
            ->assertDispatched('login-success')
            ->assertRedirect(route('kitchen.display'));

        $this->assertTrue(Auth::check());
        $this->assertSame($cocina->id, Auth::id());
        $this->assertSame('Cocina', session('welcome_toast')['role_label']);

        // Cerrar sesión y probar por Usuario y Contraseña
        Auth::logout();

        Livewire::test(PinLogin::class)
            ->call('switchMode', 'credentials')
            ->set('email', 'cocina@fastpos.local')
            ->set('password', 'password')
            ->call('submitCredentials')
            ->assertDispatched('login-success')
            ->assertRedirect(route('kitchen.display'));

        $this->assertTrue(Auth::check());
        $this->assertSame($cocina->id, Auth::id());
        $this->assertSame('Cocina', session('welcome_toast')['role_label']);
    }

    public function test_kitchen_user_can_access_cocina_tablet_mode_but_is_blocked_with_403_from_all_other_modules(): void
    {
        $this->seed(FastFoodSeeder::class);

        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 3',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $admin->id,
        ]);

        // Puede entrar a /cocina (200) en modo Tablet KDS sin navegación a otros módulos
        $this->actingAs($cocina)
            ->get(route('kitchen.display'))
            ->assertOk()
            ->assertSee('Cocina — En Vivo')
            ->assertSee('Pantalla Completa')
            ->assertSee('Sonido Activo')
            ->assertSee('Salir')
            ->assertDontSee('Gestión');

        // Bloqueado con 403 en el resto del sistema
        $this->actingAs($cocina)->get(route('pos.tables'))->assertForbidden();
        $this->actingAs($cocina)->get(route('pos.terminal', ['order' => $order->id]))->assertForbidden();
        $this->actingAs($cocina)->get(route('menu.catalog'))->assertForbidden();
        $this->actingAs($cocina)->get(route('cash.register'))->assertForbidden();
        $this->actingAs($cocina)->get(route('inventory.dashboard'))->assertForbidden();
        $this->actingAs($cocina)->get(route('menu.manager'))->assertForbidden();
        $this->actingAs($cocina)->get(route('users.manager'))->assertForbidden();
        $this->actingAs($cocina)->get(route('settings.manager'))->assertForbidden();
        $this->actingAs($cocina)->get(route('reports.index'))->assertForbidden();

        // Puede cerrar sesión correctamente en /logout
        $this->actingAs($cocina)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertFalse(Auth::check());
    }

    public function test_production_seeder_creates_kitchen_user_and_kitchen_buttons_work_for_tablet_mode(): void
    {
        $this->seed(ProductionSeeder::class);

        $cocina = User::where('role', 'cocina')->first();
        $this->assertNotNull($cocina);
        $this->assertTrue($cocina->isKitchen());
        $this->assertTrue($cocina->is_active);
        $this->assertTrue($cocina->verifyPin('4444'));

        // Probar botón "Empezar a Preparar" y "¡Listo para Entregar!" en modo cocina
        $this->seed(FastFoodSeeder::class);
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Para Llevar #9',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $cocina->id,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $papas->id,
            'quantity' => 2,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 14000,
            'notes' => 'Sin cebolla',
            'status' => 'sent',
            'sent_to_kitchen' => true,
            'kitchen_status' => 'queued',
            'sent_to_kitchen_at' => now()->subMinutes(12),
            'inventory_deducted' => true,
        ]);

        Livewire::actingAs($cocina)
            ->test(KitchenDisplay::class)
            ->assertSee('PARA LLEVAR')
            ->assertSee('Sin cebolla')
            ->assertSee('Empezar a Preparar')
            ->assertSee('¡Listo! Avisar al mesero')
            ->call('startPreparingOrder', $order->id)
            ->assertSee('Preparando...')
            ->call('markOrderReady', $order->id)
            ->assertSee('Cocina al día');

        $this->assertSame('ready', $item->fresh()->kitchen_status);
    }

    public function test_kitchen_flow_notifies_preparing_prevents_partial_ready_alerts_and_notifies_at_100_percent(): void
    {
        $this->seed(FastFoodSeeder::class);

        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $clasica = Product::where('name', 'Hamburguesa Clásica')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();
        $perro = Product::where('name', 'Perro Especial')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 5',
            'status' => 'open',
            'subtotal' => 40000,
            'total' => 40000,
            'user_id' => $mesero->id,
        ]);

        $item1 = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $clasica->id,
            'quantity' => 1,
            'unit_price' => 18000,
            'modifiers_price' => 0,
            'line_total' => 18000,
            'status' => 'sent',
            'sent_to_kitchen' => true,
            'kitchen_status' => 'queued',
            'sent_to_kitchen_at' => now(),
            'inventory_deducted' => true,
        ]);

        $item2 = OrderItem::create([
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

        $item3 = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $perro->id,
            'quantity' => 1,
            'unit_price' => 15000,
            'modifiers_price' => 0,
            'line_total' => 15000,
            'status' => 'sent',
            'sent_to_kitchen' => true,
            'kitchen_status' => 'queued',
            'sent_to_kitchen_at' => now(),
            'inventory_deducted' => true,
        ]);

        // Montar LiveNotifier para el mesero antes de las acciones de cocina
        $waiterNotifier = Livewire::actingAs($mesero)->test(LiveNotifier::class);

        // 1. Al presionar "Empezar a Preparar" -> cambia a 'preparing' y notifica al mesero
        $kds = Livewire::actingAs($cocina)
            ->test(KitchenDisplay::class)
            ->assertSee('0 de 3 listos')
            ->call('startPreparingOrder', $order->id);

        $this->assertSame('preparing', $item1->fresh()->kitchen_status);
        $this->assertSame('preparing', $item2->fresh()->kitchen_status);
        $this->assertSame('preparing', $item3->fresh()->kitchen_status);

        $prepMessage = "Mesa 5 • Orden #{$order->id} ya está en la plancha.";
        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_preparing',
            'title' => 'Cocina inició preparación',
            'message' => $prepMessage,
            'actor_id' => $cocina->id,
        ]);

        $this->actingAs($mesero);
        $waiterNotifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_preparing', title: 'Cocina inició preparación', message: $prepMessage);

        // 2. Marcar solo 1 de 3 ítems -> estado interno 'plated', muestra progreso "1 de 3 listos", NO dispara 'order_ready'
        $this->actingAs($cocina);
        $kds->call('markItemReady', $item1->id)
            ->assertSee('1 de 3 listos')
            ->assertSee('Mesa 5');

        $this->assertSame('plated', $item1->fresh()->kitchen_status);
        $this->assertSame('preparing', $item2->fresh()->kitchen_status);
        $this->assertSame(0, PosNotification::where('type', 'order_ready')->count());

        $this->actingAs($mesero);
        $waiterNotifier->call('checkNotifications')
            ->assertNotDispatched('pos-toast');

        // 3. Marcar ítem 2 y el último ítem 3 (3 de 3 listos) -> SIN cierre automático ni alerta todavía; resalta botón "¡Listo! Avisar al mesero"
        $this->actingAs($cocina);
        $kds->call('markItemReady', $item2->id)
            ->assertSee('2 de 3 listos');
        $kds->call('markItemReady', $item3->id)
            ->assertSee('3 de 3 listos')
            ->assertSee('Mesa 5')
            ->assertSee('¡Listo! Avisar al mesero');

        $this->assertSame('plated', $item3->fresh()->kitchen_status);
        $this->assertSame(0, PosNotification::where('type', 'order_ready')->count());

        $this->actingAs($mesero);
        $waiterNotifier->call('checkNotifications')
            ->assertNotDispatched('pos-toast');

        // 4. Al confirmar intencionalmente con markOrderReady ("¡Listo! Avisar al mesero") -> pasa a 'ready', mueve a Completados y notifica al mesero
        $this->actingAs($cocina);
        $kds->call('markOrderReady', $order->id)
            ->assertSee('Cocina al día');

        $this->assertSame('ready', $item1->fresh()->kitchen_status);
        $this->assertSame('ready', $item2->fresh()->kitchen_status);
        $this->assertSame('ready', $item3->fresh()->kitchen_status);

        $readyMessage = "Mesa 5 • Orden #{$order->id} — Todos los platillos (3/3) listos para retirar.";
        $this->assertDatabaseHas('pos_notifications', [
            'type' => 'order_ready',
            'title' => '¡Orden completa lista!',
            'message' => $readyMessage,
            'actor_id' => $cocina->id,
        ]);

        $this->actingAs($mesero);
        $waiterNotifier->call('checkNotifications')
            ->assertDispatched('pos-toast', type: 'order_ready', title: '¡Orden completa lista!', message: $readyMessage, sound: 'orderReady')
            ->assertDispatched('pos-sound', type: 'orderReady');
    }

    public function test_waiter_and_cashier_are_blocked_with_403_from_cocina_and_cannot_run_kitchen_actions(): void
    {
        $this->seed(FastFoodSeeder::class);

        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $cajero = User::where('email', 'cajera@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 2',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $mesero->id,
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

        // 1. Navegación en /mesas oculta por completo el enlace a /cocina para mesero y cajero
        $this->actingAs($mesero)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertDontSee(route('kitchen.display'));

        $this->actingAs($cajero)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertDontSee(route('kitchen.display'));

        // 2. Ruta directa GET /cocina devuelve 403 Forbidden para mesero y cajero
        $this->actingAs($mesero)->get(route('kitchen.display'))->assertForbidden();
        $this->actingAs($cajero)->get(route('kitchen.display'))->assertForbidden();

        // 3. Montaje directo del componente Livewire KitchenDisplay bloqueado con 403
        Livewire::actingAs($mesero)->test(KitchenDisplay::class)->assertForbidden();
        Livewire::actingAs($cajero)->test(KitchenDisplay::class)->assertForbidden();

        // 4. Invocación directa en backend de acciones críticas de cocina como mesero lanza 403 y no modifica el ítem
        $this->actingAs($mesero);
        $component = new KitchenDisplay();

        foreach ([
            fn () => $component->startPreparingOrder($order->id),
            fn () => $component->markItemReady($item->id),
            fn () => $component->toggleItemStatus($item->id),
            fn () => $component->markOrderReady($order->id),
            fn () => $component->undoOrderReady($order->id),
        ] as $action) {
            $statusCode = null;
            try {
                $action();
            } catch (HttpException $e) {
                $statusCode = $e->getStatusCode();
            }
            $this->assertSame(403, $statusCode);
        }

        $this->assertSame('queued', $item->fresh()->kitchen_status);
    }

    public function test_kitchen_and_admin_can_access_and_operate_cocina_normally(): void
    {
        $this->seed(FastFoodSeeder::class);

        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 7',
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

        // Admin ve el enlace de /cocina en la navegación y accede con 200
        $this->actingAs($admin)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee(route('kitchen.display'));

        $this->actingAs($admin)->get(route('kitchen.display'))->assertOk();
        $this->actingAs($cocina)->get(route('kitchen.display'))->assertOk();

        // Cocina inicia preparación y emplata
        Livewire::actingAs($cocina)
            ->test(KitchenDisplay::class)
            ->call('startPreparingOrder', $order->id)
            ->call('markItemReady', $item->id);

        $this->assertSame('plated', $item->fresh()->kitchen_status);

        // Admin puede confirmar orden lista y deshacer si es necesario
        Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->call('markOrderReady', $order->id);

        $this->assertSame('ready', $item->fresh()->kitchen_status);

        Livewire::actingAs($admin)
            ->test(KitchenDisplay::class)
            ->call('undoOrderReady', $order->id);

        $this->assertSame('queued', $item->fresh()->kitchen_status);
    }

    public function test_kitchen_and_waiter_elapsed_time_are_identical_and_never_reset_on_preparing(): void
    {
        $this->seed(FastFoodSeeder::class);

        $cocina = User::where('email', 'cocina@fastpos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $clasica = Product::where('name', 'Hamburguesa Clásica')->firstOrFail();

        try {
            // 1. La mesa se abre a las 12:00:00, pero la orden se envía a cocina a las 12:05:00
            Carbon::setTestNow(Carbon::create(2027, 1, 1, 12, 0, 0));

            $order = Order::create([
                'table_name' => 'Mesa 4',
                'status' => 'open',
                'subtotal' => 18000,
                'total' => 18000,
                'user_id' => $mesero->id,
            ]);

            $sentAt = Carbon::create(2027, 1, 1, 12, 5, 0);
            Carbon::setTestNow($sentAt);

            $item = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $clasica->id,
                'quantity' => 1,
                'unit_price' => 18000,
                'modifiers_price' => 0,
                'line_total' => 18000,
                'status' => 'sent',
                'sent_to_kitchen' => true,
                'kitchen_status' => 'queued',
                'sent_to_kitchen_at' => $sentAt,
                'inventory_deducted' => true,
            ]);

            // 2. A las 12:12:30 -> han pasado exactamente 7m 30s (450s) desde sent_to_kitchen_at
            Carbon::setTestNow(Carbon::create(2027, 1, 1, 12, 12, 30));

            $this->assertTrue($order->fresh()->kitchenReferenceTimestamp()->equalTo($sentAt));
            $this->assertSame(450, $order->fresh()->kitchenElapsedSeconds());

            // Ambos componentes muestran exactamente 450 segundos (7:30)
            Livewire::actingAs($cocina)
                ->test(KitchenDisplay::class)
                ->assertSeeHtml('data-server-elapsed="450"')
                ->assertSee('7:30');

            Livewire::actingAs($mesero)
                ->test(TableMap::class)
                ->assertSeeHtml('data-server-elapsed="450"')
                ->assertSee('7:30');

            // 3. A las 12:14:00 (9m 00s = 540s), cocina presiona "Empezar a Preparar"
            Carbon::setTestNow(Carbon::create(2027, 1, 1, 12, 14, 0));

            Livewire::actingAs($cocina)
                ->test(KitchenDisplay::class)
                ->call('startPreparingOrder', $order->id)
                ->assertSeeHtml('data-server-elapsed="540"')
                ->assertSee('9:00');

            $this->assertSame('preparing', $item->fresh()->kitchen_status);
            $this->assertTrue($order->fresh()->kitchenReferenceTimestamp()->equalTo($sentAt));
            $this->assertSame(540, $order->fresh()->kitchenElapsedSeconds());

            // El mesero en /mesas ve exactamente los mismos 540 segundos (9:00) y estado informativo "En preparación"
            Livewire::actingAs($mesero)
                ->test(TableMap::class)
                ->assertSeeHtml('data-server-elapsed="540"')
                ->assertSee('9:00')
                ->assertSee('En preparación');
        } finally {
            Carbon::setTestNow();
        }
    }
}
