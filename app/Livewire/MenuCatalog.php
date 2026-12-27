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
            ->withCount(['products as active_products_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $totalProductsCount = Product::query()
            ->where('is_active', true)
            ->count();

        $productsQuery = Product::query()
            ->where('is_active', true)
            ->with(['category', 'recipes.ingredient'])
            ->orderBy('category_id')
            ->orderBy('name');

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $productsQuery->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $allMatchingProducts = $productsQuery->get();

        $products = $this->selectedCategoryId
            ? $allMatchingProducts->where('category_id', $this->selectedCategoryId)->values()
            : $allMatchingProducts;

        $groupedProducts = $categories
            ->map(function (Category $category) use ($products): array {
                return [
                    'category' => $category,
                    'items' => $products->where('category_id', $category->id)->values(),
                ];
            })
            ->filter(fn (array $group): bool => $group['items']->isNotEmpty())
            ->values();

        $mobileGroupedProducts = $categories
            ->map(function (Category $category) use ($allMatchingProducts): array {
                return [
                    'category' => $category,
                    'items' => $allMatchingProducts->where('category_id', $category->id)->values(),
                ];
            })
            ->filter(fn (array $group): bool => $group['items']->isNotEmpty())
            ->values();

        return view('livewire.menu-catalog', [
            'settings' => $settings,
            'categories' => $categories,
            'totalProductsCount' => $totalProductsCount,
            'products' => $products,
            'allMatchingProducts' => $allMatchingProducts,
            'groupedProducts' => $groupedProducts,
            'mobileGroupedProducts' => $mobileGroupedProducts,
        ]);
    }
}
