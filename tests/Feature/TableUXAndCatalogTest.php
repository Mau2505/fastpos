<?php

namespace Tests\Feature;

use App\Livewire\PosTerminal;
use App\Livewire\TableMap;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableUXAndCatalogTest extends TestCase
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

    public function test_exiting_pos_terminal_with_zero_items_deletes_ghost_order_and_frees_table(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 9',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('backToTables')
            ->assertRedirect(route('pos.tables'));

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_table_map_auto_cleans_expired_empty_ghost_orders(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        Carbon::setTestNow(Carbon::create(2026, 12, 14, 14, 0, 0));

        $ghostOrder = Order::create([
            'table_name' => 'Mesa 11',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
            'locked_by_user_id' => $mesero->id,
            'locked_at' => now(),
        ]);

        // Tras 4 minutos sin ítems, TableMap limpia automáticamente la mesa fantasma
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 14, 4, 0));

        Livewire::actingAs($mesero)->test(TableMap::class);

        $this->assertDatabaseMissing('orders', ['id' => $ghostOrder->id]);
    }

    public function test_waiter_can_access_public_menu_catalog_route(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        $this->actingAs($mesero)
            ->get(route('menu.catalog'))
            ->assertOk()
            ->assertSee('Perro Especial')
            ->assertSee('Salchipapa Ranchera')
            ->assertSee('Agua 600ml')
            ->assertSee('Brownie con Helado');
    }

    public function test_simple_product_without_modifiers_adds_directly_to_ticket_in_one_tap(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $agua = Product::where('name', 'Agua 600ml')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 2',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $agua->id)
            ->assertSet('showModifierModal', false);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $agua->id,
            'quantity' => 1,
            'line_total' => 3500.00,
        ]);
        $this->assertEquals(3500.0, (float) $order->fresh()->total);
    }
}
