<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\CashShift;
use App\Models\Order;
use App\Services\CashShiftService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Caja y Turnos')]
class CashRegisterManager extends Component
{
    // Formulario de apertura de turno
    public string $openingAmount = '';

    public string $openingNotes = '';

    // Modal de movimiento de caja menor (entrada / salida)
    public bool $showMovementModal = false;

    public string $movementType = 'outflow';

    public string $movementAmount = '';

    public string $movementReason = '';

    // Modal de cierre de turno (Arqueo Ciego)
    public bool $showCloseModal = false;

    public string $declaredCash = '';

    public string $closingNotes = '';

    public int $openTablesWarningCount = 0;

    // Modal de ticket 80mm de cierre (solo visible para admin)
    public bool $showReceiptModal = false;

    public ?int $receiptShiftId = null;

    // Avisos en pantalla
    public ?string $feedbackMessage = null;

    public string $feedbackTone = 'success';

    // Pestañas del turno activo ('sales' = Ventas del Turno, 'movements' = Compras y Salidas)
    public string $activeTab = 'sales';

    // Filtros reactivos para la pestaña de Ventas del Turno
    public string $salesSearch = '';

    public string $salesMethodFilter = 'all';

    public function setActiveTab(string $tab): void
    {
        if (in_array($tab, ['sales', 'movements'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function setSalesMethodFilter(string $method): void
    {
        $this->salesMethodFilter = $method;
    }

    public function clearSalesFilters(): void
    {
        $this->salesSearch = '';
        $this->salesMethodFilter = 'all';
    }

    public function mount()
    {
        if (! Auth::user()?->canCharge()) {
            session()->flash('pos_alert', 'Solo Cajero o Administrador pueden acceder al módulo de Caja.');

            return $this->redirectRoute('pos.tables', navigate: true);
        }
    }

    public function openShift(CashShiftService $service): void
    {
        if (! Auth::user()?->canCharge()) {
            return;
        }

        $validated = $this->validate([
            'openingAmount' => ['required', 'numeric', 'min:0'],
            'openingNotes' => ['nullable', 'string', 'max:255'],
        ], [
            'openingAmount.required' => 'Ingresa la base inicial en efectivo.',
            'openingAmount.min' => 'La base inicial no puede ser negativa.',
        ]);

        try {
            $service->openShift(
                (int) Auth::id(),
                (float) $validated['openingAmount'],
                $validated['openingNotes'] ?? null
            );

            $this->openingAmount = '';
            $this->openingNotes = '';
            $this->feedbackTone = 'success';
            $this->feedbackMessage = 'Turno de caja abierto correctamente. Ya puedes cobrar mesas en el POS.';
        } catch (DomainException $e) {
            $this->feedbackTone = 'warning';
            $this->feedbackMessage = $e->getMessage();
        }
    }

    public function openMovementModal(string $type): void
    {
        $this->resetValidation();
        $this->movementType = in_array($type, ['inflow', 'outflow'], true) ? $type : 'outflow';
        $this->movementAmount = '';
        $this->movementReason = '';
        $this->showMovementModal = true;
    }

    public function closeMovementModal(): void
    {
        $this->showMovementModal = false;
    }

    public function saveMovement(CashShiftService $service): void
    {
        if (! Auth::user()?->canCharge()) {
            return;
        }

        $openShift = $service->getCurrentOpenShift();
        if (! $openShift) {
            $this->showMovementModal = false;
            $this->feedbackTone = 'warning';
            $this->feedbackMessage = 'No hay un turno abierto para registrar movimientos.';

            return;
        }

        $validated = $this->validate([
            'movementType' => ['required', 'in:inflow,outflow'],
            'movementAmount' => ['required', 'numeric', 'gt:0'],
            'movementReason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'movementAmount.required' => 'Ingresa el monto del movimiento.',
            'movementAmount.gt' => 'El monto debe ser mayor a cero.',
            'movementReason.required' => 'Indica el motivo (ej. hielo, bolsas, sencillo).',
            'movementReason.min' => 'Describe brevemente el motivo.',
        ]);

        $service->registerMovement(
            $openShift,
            (int) Auth::id(),
            $validated['movementType'],
            (float) $validated['movementAmount'],
            $validated['movementReason']
        );

        $this->showMovementModal = false;
        $this->activeTab = 'movements';
        $this->feedbackTone = 'success';
        $this->feedbackMessage = $validated['movementType'] === 'inflow'
            ? 'Entrada de efectivo registrada en el turno.'
            : 'Salida / gasto menor registrado en el turno.';
    }

    public function openCloseModal(CashShiftService $service): void
    {
        if (! Auth::user()?->canCharge()) {
            return;
        }

        if (! $service->getCurrentOpenShift()) {
            return;
        }

        $this->resetValidation();
        $this->declaredCash = '';
        $this->closingNotes = '';
        $this->openTablesWarningCount = Order::query()->where('status', 'open')->count();
        $this->showCloseModal = true;
    }

    public function closeCloseModal(): void
    {
        $this->showCloseModal = false;
    }

    public function confirmCloseShift(CashShiftService $service): void
    {
        if (! Auth::user()?->canCharge()) {
            return;
        }

        $openShift = $service->getCurrentOpenShift();
        if (! $openShift) {
            $this->showCloseModal = false;

            return;
        }

        $validated = $this->validate([
            'declaredCash' => ['required', 'numeric', 'min:0'],
            'closingNotes' => ['nullable', 'string', 'max:1000'],
        ], [
            'declaredCash.required' => 'Ingresa el efectivo físico contado en gaveta.',
            'declaredCash.min' => 'El efectivo declarado no puede ser negativo.',
        ]);

        $closedShift = $service->closeShift(
            $openShift,
            (int) Auth::id(),
            (float) $validated['declaredCash'],
            $validated['closingNotes'] ?? null
        );

        $this->showCloseModal = false;
        $this->declaredCash = '';
        $this->closingNotes = '';

        if (Auth::user()?->isAdmin()) {
            $this->receiptShiftId = $closedShift->id;
            $this->showReceiptModal = true;
            $this->feedbackTone = 'success';
            $this->feedbackMessage = 'Turno cerrado. Revisa el arqueo completo y el ticket de cierre 80mm.';
        } else {
            // Arqueo 100% ciego para cajero: no revelar esperado ni diferencia
            $this->feedbackTone = 'success';
            $this->feedbackMessage = 'Turno cerrado exitosamente. El arqueo fue enviado a administración.';
        }
    }

    public function viewShiftReceipt(int $shiftId): void
    {
        if (! Auth::user()?->isAdmin()) {
            return;
        }

        $this->receiptShiftId = $shiftId;
        $this->showReceiptModal = true;
    }

    public function closeReceiptModal(): void
    {
        $this->showReceiptModal = false;
        $this->receiptShiftId = null;
    }

    public function render(CashShiftService $service)
    {
        $settings = BusinessSetting::current();
        $isAdmin = Auth::user()?->isAdmin() ?? false;
        $openShift = $service->getCurrentOpenShift();

        $liveTotals = null;
        $shiftMovements = collect();
        $shiftSales = collect();
        $shiftSalesCount = 0;

        if ($openShift) {
            $shiftMovements = $openShift->movements()
                ->with('user:id,name')
                ->latest('id')
                ->get();

            $salesBaseQuery = Order::query()
                ->where('status', 'paid')
                ->where(function ($q) use ($openShift): void {
                    $q->where('cash_shift_id', $openShift->id)
                        ->orWhere(function ($q2) use ($openShift): void {
                            $q2->whereNull('cash_shift_id')
                                ->where('paid_at', '>=', $openShift->opened_at);
                        });
                });

            $shiftSalesCount = (clone $salesBaseQuery)->count();

            $filteredSalesQuery = (clone $salesBaseQuery)
                ->with('user:id,name');

            if ($this->salesMethodFilter !== 'all') {
                $method = $this->salesMethodFilter;
                $filteredSalesQuery->where(function ($q) use ($method): void {
                    $q->where('payment_method', $method);
                    if ($method === 'Pago Mixto') {
                        $q->orWhere('payment_method', 'mixto');
                    } else {
                        $q->orWhere(function ($q2) use ($method): void {
                            $q2->whereIn('payment_method', ['Pago Mixto', 'mixto'])
                                ->where('payment_details', 'like', "%{$method}%");
                        });
                    }
                });
            }

            $searchTerm = ltrim(trim($this->salesSearch), '#');
            if ($searchTerm !== '') {
                $filteredSalesQuery->where(function ($q) use ($searchTerm): void {
                    $q->where('reference', 'like', "%{$searchTerm}%")
                        ->orWhere('table_name', 'like', "%{$searchTerm}%")
                        ->orWhere('payment_details', 'like', "%{$searchTerm}%");

                    if (ctype_digit($searchTerm)) {
                        $q->orWhere('id', (int) $searchTerm);
                    }
                });
            }

            $shiftSales = $filteredSalesQuery
                ->latest('paid_at')
                ->latest('id')
                ->limit(100)
                ->get();

            // Solo calcular y exponer totales financieros acumulados si el usuario es administrador (Arqueo Ciego)
            if ($isAdmin) {
                $liveTotals = $service->calculateShiftTotals($openShift);
            }
        }

        // Historial de turnos cerrados únicamente para administrador
        $closedShifts = $isAdmin
            ? CashShift::query()
                ->with(['openedBy:id,name', 'closedBy:id,name'])
                ->where('status', 'closed')
                ->latest('closed_at')
                ->limit(20)
                ->get()
            : collect();

        $receiptShift = ($isAdmin && $this->receiptShiftId)
            ? CashShift::query()
                ->with([
                    'openedBy:id,name',
                    'closedBy:id,name',
                    'movements.user:id,name',
                    'orders' => fn ($q) => $q->where('status', 'paid')->whereNotNull('reference')->latest('paid_at'),
                ])
                ->find($this->receiptShiftId)
            : null;

        return view('livewire.cash-register-manager', [
            'settings' => $settings,
            'isAdmin' => $isAdmin,
            'openShift' => $openShift,
            'liveTotals' => $liveTotals,
            'shiftMovements' => $shiftMovements,
            'shiftSales' => $shiftSales,
            'shiftSalesCount' => $shiftSalesCount,
            'closedShifts' => $closedShifts,
            'receiptShift' => $receiptShift,
        ]);
    }
}
