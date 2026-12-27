<?php

namespace Tests\Feature;

use App\Livewire\CashRegisterManager;
use App\Livewire\PosTerminal;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CashShiftService;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashShiftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_cannot_charge_order_without_open_shift_and_assigns_shift_once_opened(): void
    {
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $gaseosa = Product::where('name', 'Gaseosa 400ml')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 3',
            'status' => 'open',
            'subtotal' => 4500,
            'total' => 4500,
            'user_id' => $cajera->id,
        ]);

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

        // Sin turno abierto: NO permite abrir modal de cobro ni confirmar pago
        $component = Livewire::actingAs($cajera)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('openCheckoutModal')
            ->assertSet('showCheckoutModal', false)
            ->assertSet('showNoShiftAlert', true)
            ->assertSee('No hay un turno de caja abierto. Abre turno en Caja antes de cobrar.')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', false);

        $this->assertSame('open', $order->fresh()->status);
        $this->assertNull($order->fresh()->cash_shift_id);

        // Abrir turno de caja y volver a cobrar
        $shift = app(CashShiftService::class)->openShift($cajera->id, 100000);

        $component->call('openCheckoutModal')
            ->assertSet('showCheckoutModal', true)
            ->assertSet('showNoShiftAlert', false)
            ->set('paymentMethod', 'Efectivo')
            ->set('cashReceived', '5000')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true);

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame($shift->id, $order->cash_shift_id);
    }

    public function test_mixed_payment_and_outflow_calculate_exact_expected_cash_and_nequi(): void
    {
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $service = app(CashShiftService::class);

        // Base inicial: $100.000
        $shift = $service->openShift($cajera->id, 100000, 'Base turno noche');

        // Venta mixta de $35.000 ($20.000 efectivo + $15.000 Nequi)
        Order::create([
            'table_name' => 'Mesa 5',
            'status' => 'paid',
            'subtotal' => 35000,
            'total' => 35000,
            'payment_method' => 'mixto',
            'payment_details' => [
                'splits' => [
                    ['method' => 'Efectivo', 'amount' => 20000],
                    ['method' => 'Nequi', 'amount' => 15000],
                ],
                'change' => 0,
            ],
            'inventory_deducted' => true,
            'user_id' => $cajera->id,
            'cash_shift_id' => $shift->id,
            'paid_at' => now(),
        ]);

        // Salida menor de $5.000 (hielo)
        $service->registerMovement($shift, $cajera->id, 'outflow', 5000, 'Compra bolsa de hielo');

        $totals = $service->calculateShiftTotals($shift);

        $this->assertEquals(100000.0, $totals['opening_amount']);
        $this->assertEquals(20000.0, $totals['sales_cash']);
        $this->assertEquals(15000.0, $totals['sales_nequi']);
        $this->assertEquals(0.0, $totals['sales_daviplata']);
        $this->assertEquals(0.0, $totals['sales_card']);
        $this->assertEquals(5000.0, $totals['total_outflows']);
        // 100.000 + 20.000 - 5.000 = 115.000
        $this->assertEquals(115000.0, $totals['expected_cash']);
    }

    public function test_closing_shift_with_declared_cash_records_exact_shortage_difference(): void
    {
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $service = app(CashShiftService::class);

        $shift = $service->openShift($cajera->id, 100000);

        Order::create([
            'table_name' => 'Mesa 1',
            'status' => 'paid',
            'subtotal' => 35000,
            'total' => 35000,
            'payment_method' => 'mixto',
            'payment_details' => [
                'efectivo' => 20000,
                'nequi' => 15000,
            ],
            'inventory_deducted' => true,
            'user_id' => $cajera->id,
            'cash_shift_id' => $shift->id,
            'paid_at' => now(),
        ]);

        $service->registerMovement($shift, $cajera->id, 'outflow', 5000, 'Hielo');

        // Esperado = 115.000; Declarado = 110.000 => Diferencia = -5.000 (faltante)
        $closedShift = $service->closeShift($shift, $cajera->id, 110000, 'Faltó un billete de 5 mil');

        $this->assertSame('closed', $closedShift->status);
        $this->assertSame($cajera->id, $closedShift->closed_by_user_id);
        $this->assertNotNull($closedShift->closed_at);
        $this->assertEquals(115000.0, (float) $closedShift->expected_cash);
        $this->assertEquals(110000.0, (float) $closedShift->declared_cash);
        $this->assertEquals(-5000.0, (float) $closedShift->difference);
        $this->assertEquals(20000.0, (float) $closedShift->sales_cash);
        $this->assertEquals(15000.0, (float) $closedShift->sales_nequi);
    }

    public function test_role_access_for_cash_register_and_blind_count_visibility(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $cajera = User::where('email', 'cajera@pos.local')->firstOrFail();
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        // 1. Mesero NO puede acceder a /caja (redirigido a /)
        $this->actingAs($mesero)
            ->get(route('cash.register'))
            ->assertRedirect(route('pos.tables'));

        // 2. Cajera SÍ puede acceder a /caja, pero NO ve historial ni efectivo esperado (arqueo ciego)
        $shift = app(CashShiftService::class)->openShift($cajera->id, 100000);

        $this->actingAs($cajera)
            ->get(route('cash.register'))
            ->assertOk()
            ->assertSee('Modo Arqueo Ciego activo')
            ->assertDontSee('Historial de Turnos y Auditoría de Arqueos')
            ->assertDontSee('Efectivo Esperado');

        // Al cerrar turno como Cajera, no abre ticket de diferencias y muestra mensaje ciego
        Livewire::actingAs($cajera)
            ->test(CashRegisterManager::class)
            ->call('openCloseModal')
            ->set('declaredCash', '95000')
            ->call('confirmCloseShift')
            ->assertSet('showReceiptModal', false)
            ->assertSee('Turno cerrado exitosamente. El arqueo fue enviado a administración.')
            ->assertDontSee('Historial de Turnos y Auditoría de Arqueos');

        // 3. Dueña Admin SÍ ve el historial y el descuadre del turno cerrado
        $this->actingAs($admin)
            ->get(route('cash.register'))
            ->assertOk()
            ->assertSee('Historial de Turnos y Auditoría de Arqueos')
            ->assertSee("Turno #{$shift->id}");
    }

    public function test_shift_sales_tab_lists_digital_reference_filters_by_reference_and_separates_expenses(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();
        $gaseosa = Product::where('name', 'Gaseosa 400ml')->firstOrFail();

        $shift = app(CashShiftService::class)->openShift($admin->id, 100000);

        // Venta 1: Nequi con referencia 482910 en Mesa 2
        $nequiOrder = Order::create([
            'table_name' => 'Mesa 2',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $nequiOrder])
            ->call('selectProduct', $papas->id)
            ->call('openCheckoutModal')
            ->set('paymentMethod', 'Nequi')
            ->set('paymentReference', '482910')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true);

        // Venta 2: Efectivo en Mesa 6 (sin referencia)
        $cashOrder = Order::create([
            'table_name' => 'Mesa 6',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(PosTerminal::class, ['order' => $cashOrder])
            ->call('selectProduct', $gaseosa->id)
            ->call('openCheckoutModal')
            ->set('paymentMethod', 'Efectivo')
            ->set('cashReceived', '5000')
            ->call('confirmPayment')
            ->assertSet('showReceiptModal', true);

        // Salida menor de caja: Compra bolsas de hielo
        app(CashShiftService::class)->registerMovement(
            $shift,
            $admin->id,
            'outflow',
            6000,
            'Compra bolsas de hielo'
        );

        // 1. Pestaña Ventas del Turno muestra ambas ventas y la referencia 482910, SIN mezclar salidas menores
        $component = Livewire::actingAs($admin)
            ->test(CashRegisterManager::class)
            ->assertSet('activeTab', 'sales')
            ->assertSee('Mesa 2')
            ->assertSee('Ref: #482910')
            ->assertSee('Mesa 6')
            ->assertDontSee('Compra bolsas de hielo');

        // 2. Filtro por referencia 482910 encuentra únicamente el pago Nequi
        $component->set('salesSearch', '482910')
            ->assertSee('Mesa 2')
            ->assertSee('Ref: #482910')
            ->assertDontSee('Mesa 6');

        // 3. Pestaña Compras y Salidas muestra exclusivamente el egreso sin mezclar ventas
        $component->call('setActiveTab', 'movements')
            ->assertSet('activeTab', 'movements')
            ->assertSee('Compra bolsas de hielo')
            ->assertDontSee('Ref: #482910');
    }
}
