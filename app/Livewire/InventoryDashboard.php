<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\InventoryDeductionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Inventario y Alertas')]
class InventoryDashboard extends Component
{
    public string $search = '';

    public string $statusFilter = 'all';

    // Filtros reactivos del Kardex
    public string $movementTypeFilter = 'all';

    public string $movementIngredientFilter = '';

    // Modal de + Entrada (Compra)
    public bool $showPurchaseModal = false;

    public ?int $purchaseIngredientId = null;

    public string $purchaseQuantity = '';

    public string $purchaseUnitCost = '';

    public string $purchaseReason = '';

    // Modal de - Merma Manual
    public bool $showWasteModal = false;

    public ?int $wasteIngredientId = null;

    public string $wasteQuantity = '';

    public string $wasteReason = '';

    // Mensaje de confirmación en pantalla
    public ?string $feedbackMessage = null;

    public string $feedbackTone = 'success';

    public function mount()
    {
        if (! Auth::user()?->isAdmin()) {
            session()->flash('pos_alert', 'Solo el administrador puede acceder al módulo de Inventario.');

            return $this->redirectRoute('pos.tables', navigate: true);
        }
    }

    #[On('inventory-updated')]
    public function refreshDashboard(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }

    public function openPurchaseModal(?int $ingredientId = null): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->resetValidation();
        $ingredient = $ingredientId
            ? Ingredient::find($ingredientId)
            : Ingredient::query()->orderBy('name')->first();

        $this->purchaseIngredientId = $ingredient?->id;
        $this->purchaseQuantity = '';
        $this->purchaseUnitCost = $ingredient ? (string) (float) $ingredient->unit_cost : '';
        $this->purchaseReason = 'Compra de proveedor';
        $this->showPurchaseModal = true;
    }

    public function updatedPurchaseIngredientId($value): void
    {
        $ingredient = Ingredient::find((int) $value);
        if ($ingredient) {
            $this->purchaseUnitCost = (string) (float) $ingredient->unit_cost;
        }
    }

    public function closePurchaseModal(): void
    {
        $this->showPurchaseModal = false;
    }

    public function savePurchase(InventoryDeductionService $service): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $this->validate([
            'purchaseIngredientId' => ['required', 'integer', 'exists:ingredients,id'],
            'purchaseQuantity' => ['required', 'numeric', 'gt:0'],
            'purchaseUnitCost' => ['nullable', 'numeric', 'gt:0'],
            'purchaseReason' => ['nullable', 'string', 'max:255'],
        ], [
            'purchaseIngredientId.required' => 'Selecciona un insumo.',
            'purchaseQuantity.required' => 'Ingresa la cantidad a ingresar.',
            'purchaseQuantity.gt' => 'La cantidad debe ser mayor a cero.',
            'purchaseUnitCost.gt' => 'El costo unitario debe ser mayor a cero.',
        ]);

        $ingredient = Ingredient::findOrFail((int) $validated['purchaseIngredientId']);
        $qty = (float) $validated['purchaseQuantity'];
        $newCost = $validated['purchaseUnitCost'] !== null && $validated['purchaseUnitCost'] !== ''
            ? (float) $validated['purchaseUnitCost']
            : null;
        $reason = trim((string) ($validated['purchaseReason'] ?? '')) ?: null;

        $service->registerPurchase($ingredient, $qty, $newCost, $reason);

        $this->showPurchaseModal = false;
        $this->feedbackTone = 'success';
        $this->feedbackMessage = "Entrada registrada: +{$qty} {$ingredient->unit} de {$ingredient->name}.";
        $this->dispatch('inventory-updated');
    }

    public function openWasteModal(?int $ingredientId = null): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->resetValidation();
        $this->wasteIngredientId = $ingredientId ?? Ingredient::query()->orderBy('name')->value('id');
        $this->wasteQuantity = '';
        $this->wasteReason = '';
        $this->showWasteModal = true;
    }

    public function closeWasteModal(): void
    {
        $this->showWasteModal = false;
    }

    public function saveManualWaste(InventoryDeductionService $service): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $this->validate([
            'wasteIngredientId' => ['required', 'integer', 'exists:ingredients,id'],
            'wasteQuantity' => ['required', 'numeric', 'gt:0'],
            'wasteReason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'wasteIngredientId.required' => 'Selecciona un insumo.',
            'wasteQuantity.required' => 'Ingresa la cantidad de merma.',
            'wasteQuantity.gt' => 'La cantidad debe ser mayor a cero.',
            'wasteReason.required' => 'El motivo de la merma es obligatorio.',
            'wasteReason.min' => 'Describe brevemente el motivo de la merma.',
        ]);

        $ingredient = Ingredient::findOrFail((int) $validated['wasteIngredientId']);
        $qty = (float) $validated['wasteQuantity'];

        $service->registerManualWaste($ingredient, $qty, $validated['wasteReason']);

        $this->showWasteModal = false;
        $this->feedbackTone = 'warning';
        $this->feedbackMessage = "Merma registrada: -{$qty} {$ingredient->unit} de {$ingredient->name}.";
        $this->dispatch('inventory-updated');
    }

    public function render()
    {
        $settings = BusinessSetting::current();

        // Sección 1: Resumen Financiero de Hoy
        $todaySales = (float) Order::query()
            ->where('status', 'paid')
            ->whereDate('paid_at', today())
            ->sum('total');

        $todayCogs = (float) OrderItem::query()
            ->where('status', 'sent')
            ->whereHas('order', function ($q): void {
                $q->where('status', 'paid')->whereDate('paid_at', today());
            })
            ->get(['unit_cost_snapshot', 'quantity'])
            ->sum(fn (OrderItem $item): float => (float) $item->unit_cost_snapshot * (int) $item->quantity);

        $grossProfit = round($todaySales - $todayCogs, 2);
        $marginPercent = $todaySales > 0 ? round(($grossProfit / $todaySales) * 100, 1) : 0.0;

        $todayWasteLoss = (float) InventoryMovement::query()
            ->with('ingredient:id,unit_cost')
            ->where('type', 'waste')
            ->whereDate('created_at', today())
            ->get()
            ->sum(fn (InventoryMovement $m): float => abs((float) $m->quantity) * (float) ($m->ingredient?->unit_cost ?? 0));

        $financial = [
            'sales' => $todaySales,
            'cogs' => $todayCogs,
            'gross_profit' => $grossProfit,
            'margin_percent' => $marginPercent,
            'waste_loss' => round($todayWasteLoss, 2),
        ];

        // Sección 2: Semáforo de Stock
        $allIngredients = Ingredient::query()
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => $allIngredients->count(),
            'critical' => $allIngredients->where('stock_status', 'critical')->count(),
            'warning' => $allIngredients->where('stock_status', 'warning')->count(),
            'ok' => $allIngredients->where('stock_status', 'ok')->count(),
        ];

        $filteredIngredients = $allIngredients
            ->when(trim($this->search) !== '', function ($collection) {
                $term = mb_strtolower(trim($this->search));

                return $collection->filter(fn (Ingredient $item) => str_contains(mb_strtolower($item->name), $term)
                    || str_contains(mb_strtolower((string) $item->substitution_group), $term));
            })
            ->when($this->statusFilter !== 'all', function ($collection) {
                return $collection->where('stock_status', $this->statusFilter);
            })
            ->sortBy(function (Ingredient $item) {
                $rank = match ($item->stock_status) {
                    'critical' => 0,
                    'warning' => 1,
                    default => 2,
                };

                return [$rank, $item->name];
            })
            ->values();

        // Sección 3: Kardex Filtrable (últimos 30)
        $movementsQuery = InventoryMovement::query()
            ->with(['ingredient', 'order'])
            ->latest('id');

        if ($this->movementTypeFilter !== 'all') {
            $movementsQuery->where('type', $this->movementTypeFilter);
        }

        if ($this->movementIngredientFilter !== '') {
            $movementsQuery->where('ingredient_id', (int) $this->movementIngredientFilter);
        }

        $movements = $movementsQuery->limit(30)->get();

        return view('livewire.inventory-dashboard', [
            'settings' => $settings,
            'financial' => $financial,
            'summary' => $summary,
            'allIngredients' => $allIngredients,
            'ingredients' => $filteredIngredients,
            'movements' => $movements,
        ]);
    }
}
