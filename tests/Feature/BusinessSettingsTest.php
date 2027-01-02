<?php

namespace Tests\Feature;

use App\Livewire\BusinessSettingsManager;
use App\Models\BusinessSetting;
use App\Models\CashMovement;
use App\Models\CashShift;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\FastFoodSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_and_save_business_settings(): void
    {
        $this->seed(FastFoodSeeder::class);

        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajero = User::where('email', 'cajera@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        // Cajero y Mesero reciben 403 al intentar acceder a /configuracion
        $this->actingAs($cajero)
            ->get(route('settings.manager'))
            ->assertForbidden();

        $this->actingAs($mesero)
            ->get(route('settings.manager'))
            ->assertForbidden();

        // Admin accede correctamente y ve la tarjeta de soporte / marca del desarrollador
        $this->actingAs($admin)
            ->get(route('settings.manager'))
            ->assertOk()
            ->assertSee('Configuración del Negocio')
            ->assertSee('Carlos Rojas')
            ->assertSee('FastPOS');
    }

    public function test_saving_business_settings_updates_database_and_refreshes_cache(): void
    {
        $this->seed(FastFoodSeeder::class);

        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        // Calentar caché antes de editar
        $initial = BusinessSetting::current();
        $this->assertSame('La Estiba Fast Food', $initial->business_name);

        Livewire::actingAs($admin)
            ->test(BusinessSettingsManager::class)
            ->set('business_name', 'Brasas del Norte')
            ->set('address', 'Calle 80 #15-20')
            ->set('phone', '+57 315 555 1234')
            ->set('tax_id', '901.234.567-8')
            ->set('ticket_footer', '¡Vuelve pronto!')
            ->set('ticket_width', '58mm')
            ->set('total_tables', 16)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Configuración del negocio actualizada correctamente.');

        // Verificar persistencia en BD y actualización inmediata de BusinessSetting::current() (caché invalidada)
        $updated = BusinessSetting::current();
        $this->assertSame('Brasas del Norte', $updated->business_name);
        $this->assertSame('Calle 80 #15-20', $updated->address);
        $this->assertSame('+57 315 555 1234', $updated->phone);
        $this->assertSame('901.234.567-8', $updated->tax_id);
        $this->assertSame('¡Vuelve pronto!', $updated->ticket_footer);
        $this->assertSame('58mm', $updated->ticket_width);
        $this->assertSame(16, $updated->total_tables);

        // El nuevo nombre se refleja dinámicamente en la barra superior
        $this->actingAs($admin)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee('Brasas del Norte');
    }

    public function test_production_seeder_creates_clean_admin_and_base_settings_without_test_data(): void
    {
        $this->seed(ProductionSeeder::class);

        $settings = BusinessSetting::current();
        $this->assertSame(1, BusinessSetting::count());
        $this->assertSame(10, $settings->total_tables);
        $this->assertSame('80mm', $settings->ticket_width);
        $this->assertSame('¡Gracias por su compra!', $settings->ticket_footer);

        // Usuarios base de producción: administrador inicial y cocina (tablet KDS)
        $this->assertSame(2, User::count());
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);
        $this->assertNotNull($admin->pin_hash);

        $kitchen = User::where('role', 'cocina')->firstOrFail();
        $this->assertTrue($kitchen->isKitchen());
        $this->assertTrue($kitchen->is_active);
        $this->assertNotNull($kitchen->pin_hash);

        // Sin datos de prueba (órdenes, ventas, turnos ni movimientos de caja)
        $this->assertSame(0, Order::count());
        $this->assertSame(0, CashShift::count());
        $this->assertSame(0, CashMovement::count());
    }
}
