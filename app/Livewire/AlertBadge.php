<?php

namespace App\Livewire;

use App\Models\Ingredient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class AlertBadge extends Component
{
    public int $alertCount = 0;

    public int $criticalCount = 0;

    public int $warningCount = 0;

    public function mount(): void
    {
        $this->refreshCounts();
    }

    #[On('inventory-updated')]
    public function refreshCounts(): void
    {
        if (! Auth::user()?->canCharge()) {
            return;
        }

        $ingredients = Ingredient::query()->get(['id', 'current_stock', 'min_stock']);

        $this->criticalCount = $ingredients->where('stock_status', 'critical')->count();
        $this->warningCount = $ingredients->where('stock_status', 'warning')->count();
        $this->alertCount = $this->criticalCount + $this->warningCount;
    }

    /**
     * @return Collection<int, Ingredient>
     */
    protected function loadAlertItems(): Collection
    {
        $ingredients = Ingredient::query()
            ->get(['id', 'name', 'unit', 'current_stock', 'min_stock'])
            ->filter(fn (Ingredient $ingredient): bool => in_array($ingredient->stock_status, ['critical', 'warning'], true))
            ->sortBy([
                fn (Ingredient $a, Ingredient $b): int => ($a->stock_status === 'critical' ? 0 : 1) <=> ($b->stock_status === 'critical' ? 0 : 1),
                fn (Ingredient $a, Ingredient $b): int => (float) $a->current_stock <=> (float) $b->current_stock,
                fn (Ingredient $a, Ingredient $b): int => strcmp($a->name, $b->name),
            ])
            ->values();

        $this->criticalCount = $ingredients->where('stock_status', 'critical')->count();
        $this->warningCount = $ingredients->where('stock_status', 'warning')->count();
        $this->alertCount = $this->criticalCount + $this->warningCount;

        return $ingredients;
    }

    public function render()
    {
        $alertItems = $this->loadAlertItems();

        return view('livewire.alert-badge', [
            'alertItems' => $alertItems,
            'isAdmin' => Auth::user()?->isAdmin() ?? false,
        ]);
    }
}
