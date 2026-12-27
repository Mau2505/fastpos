<?php

namespace Tests\Feature;

use App\Livewire\AlertBadge;
use App\Models\Ingredient;
use App\Models\User;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AlertBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_admin_and_cashier_see_alert_badge_with_exact_red_and_yellow_counts(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();

        // Normalizar todos los ingredientes a nivel saludable primero
        Ingredient::query()->update(['current_stock' => 5000, 'min_stock' => 10]);

        // Crear exactamente 1 alerta roja (critical: stock <= min) y 1 alerta amarilla (warning: min < stock <= min * 1.3)
        Ingredient::where('name', 'Pan Brioche')->update(['current_stock' => 0, 'min_stock' => 10]);
        Ingredient::where('name', 'Carne Artesanal 150g')->update(['current_stock' => 12, 'min_stock' => 10]);

        // Admin ve el badge con 1 roja, 1 amarilla y el enlace "Ir a Inventario"
        $this->actingAs($admin)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee('Alertas de Stock')
            ->assertSee('Ir a Inventario');

        Livewire::actingAs($admin)
            ->test(AlertBadge::class)
            ->assertSet('criticalCount', 1)
            ->assertSet('warningCount', 1)
            ->assertSet('alertCount', 2)
            ->assertSee('Rojas (1)')
            ->assertSee('Amarillas (1)')
            ->assertSee('Ir a Inventario');

        // Cajera también ve el badge con los mismos conteos, pero SIN enlace a Inventario
        $this->actingAs($cajera)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee('Alertas de Stock')
            ->assertDontSee('Ir a Inventario');

        Livewire::actingAs($cajera)
            ->test(AlertBadge::class)
            ->assertSet('criticalCount', 1)
            ->assertSet('warningCount', 1)
            ->assertSet('alertCount', 2)
            ->assertSee('Rojas (1)')
            ->assertSee('Amarillas (1)')
            ->assertDontSee('Ir a Inventario');
    }

    public function test_alert_badge_lists_only_red_and_yellow_items_with_exact_quantities_and_excludes_healthy_stock(): void
    {
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();

        // Todos saludables por defecto
        Ingredient::query()->update(['current_stock' => 5000, 'min_stock' => 10]);

        // 1 Rojo (0 und) y 1 Amarillo (12 und, min 10)
        Ingredient::where('name', 'Pan Brioche')->update(['current_stock' => 0, 'min_stock' => 10]);
        Ingredient::where('name', 'Carne Artesanal 150g')->update(['current_stock' => 12, 'min_stock' => 10]);

        Livewire::actingAs($cajera)
            ->test(AlertBadge::class)
            ->assertSee('Pan Brioche')
            ->assertSee('0 und')
            ->assertSee('Carne Artesanal 150g')
            ->assertSee('12 und')
            ->assertSee('Mín: 10 und')
            // Insumo saludable NO debe aparecer en la lista de alertas
            ->assertDontSee('Queso Cheddar');
    }

    public function test_waiter_does_not_see_alert_badge_or_inventory_access_in_navbar(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        $this->actingAs($mesero)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertDontSee('Alertas de Stock')
            ->assertDontSee('Ir a Inventario')
            ->assertDontSee(route('inventory.dashboard'));
    }
}
