<?php

namespace Tests\Feature;

use App\Livewire\PinLogin;
use App\Livewire\PosTerminal;
use App\Livewire\UserManager;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryDeductionService;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PinAuthAndUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_unauthenticated_user_visiting_home_is_redirected_to_login(): void
    {
        $this->get(route('pos.tables'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Dueña Admin')
            ->assertSee('Cajera')
            ->assertSee('Mesero 1');
    }

    public function test_pin_login_authenticates_with_valid_pin_and_rejects_wrong_pin(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        // PIN incorrecto falla y limpia dígitos
        Livewire::test(PinLogin::class)
            ->call('selectUser', $admin->id)
            ->call('appendDigit', '9')
            ->call('appendDigit', '9')
            ->call('appendDigit', '9')
            ->call('appendDigit', '9')
            ->assertSet('pin', '')
            ->assertSee('PIN incorrecto. Inténtalo de nuevo.');

        $this->assertFalse(Auth::check());

        // PIN correcto (1111) autentica y redirige a /
        Livewire::test(PinLogin::class)
            ->call('selectUser', $admin->id)
            ->call('appendDigit', '1')
            ->call('appendDigit', '1')
            ->call('appendDigit', '1')
            ->call('appendDigit', '1')
            ->assertRedirect(route('pos.tables'));

        $this->assertTrue(Auth::check());
        $this->assertSame($admin->id, Auth::id());
    }

    public function test_inactive_user_cannot_login_or_access_pos(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $mesero->forceFill(['is_active' => false])->save();

        // No aparece ni puede iniciar sesión en PinLogin
        Livewire::test(PinLogin::class)
            ->assertDontSee('Mesero 1')
            ->call('selectUser', $mesero->id)
            ->assertSet('selectedUserId', null)
            ->assertSee('Este usuario no se encuentra activo.');

        $this->assertFalse($mesero->verifyPin('3333'));

        // Si tenía sesión previa, el middleware lo expulsa a /login
        $this->actingAs($mesero)
            ->get(route('pos.tables'))
            ->assertRedirect(route('login'));

        $this->assertFalse(Auth::check());
    }

    public function test_only_admin_can_access_users_and_create_employee_with_hashed_pin(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        // Cajera y Mesero no pueden entrar a /usuarios
        $this->actingAs($cajera)
            ->get(route('users.manager'))
            ->assertRedirect(route('pos.tables'));

        $this->actingAs($mesero)
            ->get(route('users.manager'))
            ->assertRedirect(route('pos.tables'));

        // Admin sí entra y crea nuevo empleado con PIN hasheado
        $this->actingAs($admin)
            ->get(route('users.manager'))
            ->assertOk()
            ->assertSee('Equipo y Accesos por PIN');

        Livewire::actingAs($admin)
            ->test(UserManager::class)
            ->call('openCreateModal')
            ->set('name', 'Camilo Mesero')
            ->set('email', '')
            ->set('role', 'mesero')
            ->set('pin', '4567')
            ->set('isActive', true)
            ->call('saveUser')
            ->assertHasNoErrors();

        $created = User::where('name', 'Camilo Mesero')->firstOrFail();
        $this->assertSame('camilo.mesero@pos.local', $created->email);
        $this->assertSame('mesero', $created->role);
        $this->assertTrue($created->is_active);
        $this->assertNotSame('4567', $created->pin_hash);
        $this->assertTrue(Hash::check('4567', $created->pin_hash));
        $this->assertTrue($created->verifyPin('4567'));

        // Admin no puede desactivarse a sí mismo ni quitarse rol admin
        Livewire::actingAs($admin)
            ->test(UserManager::class)
            ->call('toggleActive', $admin->id)
            ->assertSee('No puedes desactivar tu propio usuario administrador.');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_cashier_requires_valid_admin_pin_to_cancel_sent_kitchen_item(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $papasProduct = Product::where('name', 'Porción de Papas')->firstOrFail();
        $papasIng = Ingredient::where('name', 'Papas a la Francesa')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 2',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $cajera->id,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $papasProduct->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 7000,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        // Enviar a cocina (descuenta 200g -> queda 2800g)
        app(InventoryDeductionService::class)->sendPendingItemsToKitchen($order);
        $this->assertSame('sent', $item->fresh()->status);

        // 1. Cajera intenta cancelar SIN PIN o con PIN de mesero -> rechazada
        $component = Livewire::actingAs($cajera)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('requestRemoveItem', $item->id)
            ->assertSet('showCancelModal', true)
            ->assertSee('PIN de Autorización (Admin)')
            ->set('cancellationReason', 'Se cayó el plato')
            ->set('adminAuthPin', '3333') // PIN de mesero, no admin
            ->call('resolveItemCancellation', 'waste')
            ->assertSet('showCancelModal', true)
            ->assertSee('PIN de administrador inválido');

        $this->assertSame('sent', $item->fresh()->status);

        // 2. Con PIN válido de Dueña Admin (1111) -> autoriza y registra nombre en motivo y Kardex
        $component->set('adminAuthPin', '1111')
            ->call('resolveItemCancellation', 'waste')
            ->assertSet('showCancelModal', false)
            ->assertDispatched('inventory-updated');

        $item->refresh();
        $this->assertSame('cancelled_wasted', $item->status);
        $this->assertStringContainsString("Autorizado por: {$admin->name}", (string) $item->cancellation_reason);

        $movement = InventoryMovement::where('order_item_id', $item->id)
            ->where('ingredient_id', $papasIng->id)
            ->firstOrFail();

        $this->assertSame('waste', $movement->type);
        $this->assertStringContainsString("Autorizado por: {$admin->name}", (string) $movement->reason);
    }

    public function test_successful_login_flashes_welcome_toast_with_user_name_and_role_and_dispatches_sounds(): void
    {
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();

        // PIN incorrecto dispara evento de error de audio/animación
        Livewire::test(PinLogin::class)
            ->call('selectUser', $cajera->id)
            ->call('appendDigit', '0')
            ->call('appendDigit', '0')
            ->call('appendDigit', '0')
            ->call('appendDigit', '0')
            ->assertDispatched('login-error');

        // PIN correcto (2222) dispara login-success y guarda welcome_toast en sesión
        Livewire::test(PinLogin::class)
            ->call('selectUser', $cajera->id)
            ->call('appendDigit', '2')
            ->call('appendDigit', '2')
            ->call('appendDigit', '2')
            ->call('appendDigit', '2')
            ->assertDispatched('login-success')
            ->assertRedirect(route('pos.tables'));

        $welcome = session('welcome_toast');
        $this->assertIsArray($welcome);
        $this->assertContains($welcome['greeting'], ['Buenos días', 'Buenas tardes', 'Buenas noches']);
        $this->assertSame($cajera->name, $welcome['user_name']);
        $this->assertSame('Cajero', $welcome['role_label']);
        $this->assertNotEmpty($welcome['time']);

        // Al cargar el layout principal, se renderiza la tarjeta central de bienvenida
        $this->actingAs($cajera)
            ->withSession(['welcome_toast' => $welcome])
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee("¡{$welcome['greeting']}, {$cajera->name}!")
            ->assertSee('Sesión de Cajero')
            ->assertSee('Comenzar');
    }

    public function test_user_can_login_with_email_and_password_tab_and_receives_welcome_toast(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        // Contraseña incorrecta falla y dispara login-error
        Livewire::test(PinLogin::class)
            ->call('switchMode', 'credentials')
            ->assertSet('loginMode', 'credentials')
            ->set('email', $admin->email)
            ->set('password', 'wrong-password')
            ->call('submitCredentials')
            ->assertDispatched('login-error')
            ->assertSee('Credenciales incorrectas');

        $this->assertFalse(Auth::check());

        // Credenciales válidas autentican, generan welcome_toast y redirigen
        Livewire::test(PinLogin::class)
            ->call('switchMode', 'credentials')
            ->set('email', $admin->email)
            ->set('password', 'password')
            ->call('submitCredentials')
            ->assertDispatched('login-success')
            ->assertRedirect(route('pos.tables'));

        $this->assertTrue(Auth::check());
        $this->assertSame($admin->id, Auth::id());

        $welcome = session('welcome_toast');
        $this->assertIsArray($welcome);
        $this->assertSame($admin->name, $welcome['user_name']);
        $this->assertSame('Administrador', $welcome['role_label']);
    }
}
