<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Carta del Día')]
class MenuCatalog extends Component
{
    public string $search = '';

    public ?int $selectedCategoryId = null;

    public function selectCategory(?int $categoryId): void
    {
        $this->selectedCategoryId = $categoryId;
    }

    public function render()
    {
        $settings = BusinessSetting::current();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $productsQuery = Product::query()
            ->where('is_active', true)
            ->with(['category', 'recipes.ingredient'])
            ->orderBy('category_id')
            ->orderBy('name');

        if ($this->selectedCategoryId) {
            $productsQuery->where('category_id', $this->selectedCategoryId);
        }

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $productsQuery->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        return view('livewire.menu-catalog', [
            'settings' => $settings,
            'categories' => $categories,
            'products' => $productsQuery->get(),
        ]);
    }
}
