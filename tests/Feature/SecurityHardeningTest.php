<?php

namespace Tests\Feature;

use App\Livewire\CashRegisterManager;
use App\Livewire\InventoryDashboard;
use App\Livewire\MenuManager;
use App\Livewire\PinLogin;
use App\Livewire\ReportsManager;
use App\Livewire\TableMap;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_all_http_responses_include_security_headers(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        // Respuesta pública (/login)
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('X-XSS-Protection', '1; mode=block');

        // Respuesta autenticada (/)
        $this->actingAs($admin)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Sobre HTTPS incluye HSTS
        $this->get('https://localhost/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_pin_login_blocks_brute_force_after_five_failed_attempts(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $key = 'pin-login:' . $admin->id . '|127.0.0.1';
        RateLimiter::clear($key);

        $component = Livewire::test(PinLogin::class)
            ->call('selectUser', $admin->id);

        // 5 intentos fallidos consecutivos
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $component->set('pin', '9999')
                ->call('submitPin')
                ->assertNoRedirect();
        }

        // El 6to intento (incluso con el PIN correcto 1111) queda bloqueado por rate limit
        $component->set('pin', '1111')
            ->call('submitPin')
            ->assertNoRedirect()
            ->assertSee('Demasiados intentos fallidos');

        $this->assertFalse(Auth::check());

        RateLimiter::clear($key);
    }

    public function test_waiter_cannot_invoke_restricted_livewire_methods_or_backup_directly(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $pan = Ingredient::where('name', 'Pan Brioche')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 1',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
            'user_id' => $mesero->id,
        ]);

        // Capa 1: El acceso inicial a componentes restringidos redirige al mesero fuera del módulo
        Livewire::actingAs($mesero)->test(CashRegisterManager::class)->assertRedirect(route('pos.tables'));
        Livewire::actingAs($mesero)->test(ReportsManager::class)->assertRedirect(route('pos.tables'));
        Livewire::actingAs($mesero)->test(InventoryDashboard::class)->assertRedirect(route('pos.tables'));
        Livewire::actingAs($mesero)->test(MenuManager::class)->assertRedirect(route('pos.tables'));

        // Capa 2: Incluso si un atacante tiene un snapshot válido (ej. degradación de rol en vivo)
        // e invoca directamente acciones sensibles de backend, recibe 403 Forbidden
        $cashComponent = Livewire::actingAs($admin)->test(CashRegisterManager::class);
        $this->actingAs($mesero);
        $cashComponent->set('openingAmount', '50000')->call('openShift')->assertForbidden();

        $cashCloseComponent = Livewire::actingAs($admin)->test(CashRegisterManager::class);
        $this->actingAs($mesero);
        $cashCloseComponent->set('declaredCash', '50000')->call('confirmCloseShift')->assertForbidden();

        $reportsComponent = Livewire::actingAs($admin)->test(ReportsManager::class);
        $this->actingAs($mesero);
        $reportsComponent->call('exportSalesCsv')->assertForbidden();

        $inventoryComponent = Livewire::actingAs($admin)->test(InventoryDashboard::class);
        $this->actingAs($mesero);
        $inventoryComponent->set('purchaseIngredientId', $pan->id)->set('purchaseQuantity', '10')->call('savePurchase')->assertForbidden();

        $menuComponent = Livewire::actingAs($admin)->test(MenuManager::class);
        $this->actingAs($mesero);
        $menuComponent->set('catName', 'Hackeada')->call('saveCategory')->assertForbidden();

        // Ruta de backup -> 403 Forbidden
        $this->actingAs($mesero)
            ->get(route('reports.backup'))
            ->assertForbidden();

        // En TableMap (componente accesible para mesero), invocar forceUnlock directamente -> 403 Forbidden
        Livewire::actingAs($mesero)
            ->test(TableMap::class)
            ->call('forceUnlock', $order->id)
            ->assertForbidden();
    }

    public function test_lazy_loading_prevention_is_active_outside_production(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
    }
}
