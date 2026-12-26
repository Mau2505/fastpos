<?php

namespace App\Livewire;

use App\Models\Ingredient;
use Livewire\Attributes\On;
use Livewire\Component;

class AlertBadge extends Component
{
    public int $alertCount = 0;

    public int $criticalCount = 0;

    public function mount(): void
    {
        $this->refreshCounts();
    }

    #[On('inventory-updated')]
    public function refreshCounts(): void
    {
        $ingredients = Ingredient::all(['id', 'current_stock', 'min_stock']);

        $this->criticalCount = $ingredients->where('stock_status', 'critical')->count();
        $this->alertCount = $ingredients->whereIn('stock_status', ['critical', 'warning'])->count();
    }

    public function render()
    {
        return view('livewire.alert-badge');
    }
}
