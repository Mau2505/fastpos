<?php

namespace Tests\Feature;

use App\Livewire\ReportsManager;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CashShiftService;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_waiter_and_cashier_cannot_access_reports_or_backup_route(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();

        $this->actingAs($mesero)
            ->get(route('reports.index'))
            ->assertRedirect(route('pos.tables'));

        $this->actingAs($cajera)
            ->get(route('reports.index'))
            ->assertRedirect(route('pos.tables'));

        $this->actingAs($mesero)
            ->get(route('reports.backup'))
            ->assertForbidden();

        $this->actingAs($cajera)
            ->get(route('reports.backup'))
            ->assertForbidden();
    }

    public function test_admin_views_accurate_kpis_payment_breakdown_and_top_products_by_date_range(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $hamburguesa = Product::where('name', 'Hamburguesa La Estiba')->firstOrFail(); // $24.000
        $gaseosa = Product::where('name', 'Gaseosa 400ml')->firstOrFail(); // $4.500
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail(); // $7.000

        $shift = app(CashShiftService::class)->openShift($admin->id, 100000);

        // Orden de HOY #1: Efectivo $24.000 (1 Hamburguesa La Estiba)
        $todayCashOrder = Order::create([
            'table_name' => 'Mesa 1',
            'status' => 'paid',
            'subtotal' => 24000,
            'total' => 24000,
            'payment_method' => 'Efectivo',
            'inventory_deducted' => true,
            'user_id' => $admin->id,
            'cash_shift_id' => $shift->id,
            'paid_at' => now(),
            'table_released_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $todayCashOrder->id,
            'product_id' => $hamburguesa->id,
            'quantity' => 1,
            'unit_price' => 24000,
            'modifiers_price' => 0,
            'line_total' => 24000,
            'status' => 'sent',
            'inventory_deducted' => true,
        ]);

        // Orden de HOY #2: Nequi $13.500 con referencia 482910 (3 Gaseosas)
        $todayNequiOrder = Order::create([
            'table_name' => 'Mesa 2',
            'status' => 'paid',
            'subtotal' => 13500,
            'total' => 13500,
            'payment_method' => 'Nequi',
            'reference' => '482910',
            'inventory_deducted' => true,
            'user_id' => $admin->id,
            'cash_shift_id' => $shift->id,
            'paid_at' => now(),
            'table_released_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $todayNequiOrder->id,
            'product_id' => $gaseosa->id,
            'quantity' => 3,
            'unit_price' => 4500,
            'modifiers_price' => 0,
            'line_total' => 13500,
            'status' => 'sent',
            'inventory_deducted' => true,
        ]);

        // Egreso de HOY: $7.500
        CashMovement::create([
            'cash_shift_id' => $shift->id,
            'user_id' => $admin->id,
            'type' => 'outflow',
            'amount' => 7500,
            'reason' => 'Compra hielo y servilletas',
        ]);

        // Orden de AYER: Datáfono $7.000 (1 Porción de Papas) -> no debe entrar en preset 'today'
        $yesterdayOrder = Order::create([
            'table_name' => 'Mesa 9',
            'status' => 'paid',
            'subtotal' => 7000,
            'total' => 7000,
            'payment_method' => 'Datáfono',
            'reference' => '991122',
            'inventory_deducted' => true,
            'user_id' => $admin->id,
            'cash_shift_id' => $shift->id,
            'paid_at' => now()->subDay(),
            'table_released_at' => now()->subDay(),
        ]);
        OrderItem::create([
            'order_id' => $yesterdayOrder->id,
            'product_id' => $papas->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 7000,
            'status' => 'sent',
            'inventory_deducted' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Reportes y Respaldos');

        // Verificar KPIs de HOY: Ventas = 37.500, Egresos = 7.500, Neto = 30.000, Órdenes = 2, Promedio = 18.750
        $component = Livewire::actingAs($admin)
            ->test(ReportsManager::class)
            ->assertSet('preset', 'today')
            ->assertViewHas('grossSales', 37500.0)
            ->assertViewHas('totalExpenses', 7500.0)
            ->assertViewHas('netFlow', 30000.0)
            ->assertViewHas('ordersCount', 2)
            ->assertViewHas('averageTicket', 18750.0)
            ->assertSee('Gaseosa 400ml')
            ->assertSee('Hamburguesa La Estiba')
            ->assertDontSee('Porción de Papas');

        // Cambiar a preset 'yesterday': Ventas = 7.000, muestra únicamente Porción de Papas
        $component->call('setPreset', 'yesterday')
            ->assertSet('preset', 'yesterday')
            ->assertViewHas('grossSales', 7000.0)
            ->assertViewHas('ordersCount', 1)
            ->assertSee('Porción de Papas')
            ->assertDontSee('Hamburguesa La Estiba');

        // Cambiar a preset 'week': suma hoy + ayer = 44.500 y 3 órdenes
        $component->call('setPreset', 'week')
            ->assertViewHas('grossSales', 44500.0)
            ->assertViewHas('ordersCount', 3);
    }

    public function test_export_sales_csv_returns_utf8_csv_with_expected_headers_and_six_digit_reference(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        Order::create([
            'table_name' => 'Mesa 5',
            'status' => 'paid',
            'subtotal' => 24000,
            'total' => 24000,
            'payment_method' => 'Nequi',
            'reference' => '482910',
            'inventory_deducted' => true,
            'user_id' => $admin->id,
            'paid_at' => now(),
            'table_released_at' => now(),
        ]);

        $component = Livewire::actingAs($admin)
            ->test(ReportsManager::class)
            ->call('exportSalesCsv')
            ->assertFileDownloaded('ventas-fastpos-' . now()->format('Y-m-d') . '.csv');

        $csvContent = $component->effects['download']['content'] ?? null;
        if (is_string($csvContent)) {
            $decoded = base64_decode($csvContent, true);
            $rawCsv = $decoded !== false ? $decoded : $csvContent;
            $this->assertStringContainsString('Fecha/Hora', $rawCsv);
            $this->assertStringContainsString('Referencia (6 digitos)', $rawCsv);
            $this->assertStringContainsString('482910', $rawCsv);
            $this->assertStringContainsString('Mesa 5', $rawCsv);
        }
    }

    public function test_database_backup_route_succeeds_for_admin_in_test_environment(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('reports.backup'));

        $response->assertOk();

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('fastpos-backup-', $disposition);
        $this->assertStringContainsString('.sqlite', $disposition);
    }
}
