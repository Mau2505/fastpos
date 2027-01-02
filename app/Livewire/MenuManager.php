<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductRecipe;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Menú, Ingredientes y Recetas')]
class MenuManager extends Component
{
    public string $activeTab = 'products';

    public string $productCategoryFilter = '';

    public ?string $feedbackMessage = null;

    // --- Modal Producto + Constructor de Receta ---
    public bool $showProductModal = false;

    public ?int $editingProductId = null;

    public string $productName = '';

    public ?int $productCategoryId = null;

    public string $productPrice = '';

    public string $productDescription = '';

    public bool $productIsActive = true;

    public bool $productRequiresKitchen = true;

    /** @var array<int, array{ingredient_id: string|int, quantity: string|float, is_removable: bool}> */
    public array $recipeRows = [];

    // --- Modal Ingrediente ---
    public bool $showIngredientModal = false;

    public ?int $editingIngredientId = null;

    public string $ingName = '';

    public string $ingUnit = 'und';

    public string $ingCurrentStock = '0';

    public string $ingMinStock = '0';

    public string $ingUnitCost = '0';

    public string $ingSubstitutionGroup = '';

    public bool $ingAllowAsExtra = false;

    public string $ingExtraPrice = '0';

    public string $ingExtraQuantity = '1';

    /** @var array<int, int|string> Categorías donde aplica este ingrediente como extra */
    public array $ingExtraCategoryIds = [];

    // --- Modal Categoría ---
    public bool $showCategoryModal = false;

    public ?int $editingCategoryId = null;

    public string $catName = '';

    public int $catSortOrder = 0;

    public bool $catIsActive = true;

    public function mount()
    {
        if (! Auth::user()?->isAdmin()) {
            session()->flash('pos_alert', 'Solo el Cajero Admin puede gestionar el menú y las recetas.');

            return $this->redirectRoute('pos.tables', navigate: true);
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['products', 'ingredients', 'categories'], true) ? $tab : 'products';
    }

    // =========================================================================
    // PESTAÑA 1: PRODUCTOS Y CONSTRUCTOR DE RECETAS (ESCANDALLO)
    // =========================================================================

    public function openProductModal(?int $productId = null): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->resetValidation();
        $this->editingProductId = $productId;

        if ($productId) {
            $product = Product::with('recipes')->findOrFail($productId);
            $this->productName = $product->name;
            $this->productCategoryId = $product->category_id;
            $this->productPrice = (string) (float) $product->price;
            $this->productDescription = (string) ($product->description ?? '');
            $this->productIsActive = (bool) $product->is_active;
            $this->productRequiresKitchen = (bool) $product->requires_kitchen;
            $this->recipeRows = $product->recipes->map(fn (ProductRecipe $r) => [
                'ingredient_id' => (string) $r->ingredient_id,
                'quantity' => (string) (float) $r->quantity,
                'is_removable' => (bool) $r->is_removable,
            ])->values()->all();
        } else {
            $this->productName = '';
            $this->productCategoryId = Category::query()->orderBy('sort_order')->value('id');
            $this->productPrice = '';
            $this->productDescription = '';
            $this->productIsActive = true;
            $this->productRequiresKitchen = true;
            $this->recipeRows = [
                ['ingredient_id' => '', 'quantity' => '1', 'is_removable' => true],
            ];
        }

        $this->showProductModal = true;
    }

    public function closeProductModal(): void
    {
        $this->showProductModal = false;
    }

    public function addRecipeRow(): void
    {
        $this->recipeRows[] = [
            'ingredient_id' => '',
            'quantity' => '1',
            'is_removable' => true,
        ];
    }

    public function removeRecipeRow(int $index): void
    {
        unset($this->recipeRows[$index]);
        $this->recipeRows = array_values($this->recipeRows);
    }

    public function saveProduct(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $this->validate([
            'productName' => ['required', 'string', 'min:2', 'max:120'],
            'productCategoryId' => ['required', 'integer', 'exists:categories,id'],
            'productPrice' => ['required', 'numeric', 'min:0'],
            'productDescription' => ['nullable', 'string', 'max:500'],
            'productIsActive' => ['boolean'],
            'productRequiresKitchen' => ['boolean'],
            'recipeRows' => ['array'],
            'recipeRows.*.ingredient_id' => ['nullable', 'integer', 'exists:ingredients,id'],
            'recipeRows.*.quantity' => ['nullable', 'numeric', 'gt:0'],
            'recipeRows.*.is_removable' => ['boolean'],
        ], [
            'productName.required' => 'El nombre del producto es obligatorio.',
            'productCategoryId.required' => 'Selecciona una categoría.',
            'productPrice.required' => 'Ingresa el precio de venta.',
        ]);

        DB::transaction(function () use ($validated): void {
            $product = $this->editingProductId
                ? Product::findOrFail($this->editingProductId)
                : new Product();

            $product->fill([
                'name' => trim($validated['productName']),
                'category_id' => (int) $validated['productCategoryId'],
                'price' => round((float) $validated['productPrice'], 2),
                'description' => trim((string) ($validated['productDescription'] ?? '')) ?: null,
                'is_active' => (bool) $validated['productIsActive'],
                'requires_kitchen' => (bool) $validated['productRequiresKitchen'],
            ])->save();

            // Sincronizar receta evitando duplicados de ingredient_id
            $product->recipes()->delete();

            $seenIngredients = [];
            foreach ($this->recipeRows as $row) {
                $ingId = (int) ($row['ingredient_id'] ?? 0);
                $qty = (float) ($row['quantity'] ?? 0);

                if ($ingId <= 0 || $qty <= 0 || isset($seenIngredients[$ingId])) {
                    continue;
                }

                $seenIngredients[$ingId] = true;

                ProductRecipe::create([
                    'product_id' => $product->id,
                    'ingredient_id' => $ingId,
                    'quantity' => round($qty, 2),
                    'is_removable' => (bool) ($row['is_removable'] ?? true),
                ]);
            }
        });

        $this->showProductModal = false;
        $this->feedbackMessage = $this->editingProductId
            ? 'Producto y receta actualizados correctamente.'
            : 'Producto creado con su escandallo correctamente.';
    }

    public function deleteProduct(int $productId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $product = Product::find($productId);
        if ($product) {
            $product->delete(); // SoftDelete
            $this->feedbackMessage = "Producto «{$product->name}» eliminado del menú (historial preservado).";
        }
    }

    // =========================================================================
    // PESTAÑA 2: CATÁLOGO DE INGREDIENTES
    // =========================================================================

    public function openIngredientModal(?int $ingredientId = null): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->resetValidation();
        $this->editingIngredientId = $ingredientId;

        if ($ingredientId) {
            $ing = Ingredient::with('extraCategories:id')->findOrFail($ingredientId);
            $this->ingName = $ing->name;
            $this->ingUnit = $ing->unit;
            $this->ingCurrentStock = (string) (float) $ing->current_stock;
            $this->ingMinStock = (string) (float) $ing->min_stock;
            $this->ingUnitCost = (string) (float) $ing->unit_cost;
            $this->ingSubstitutionGroup = (string) ($ing->substitution_group ?? '');
            $this->ingAllowAsExtra = (bool) $ing->allow_as_extra;
            $this->ingExtraPrice = (string) (float) $ing->extra_price;
            $this->ingExtraQuantity = (string) (float) $ing->extra_quantity;
            $this->ingExtraCategoryIds = $ing->extraCategories->pluck('id')->map(fn ($id) => (string) $id)->all();
        } else {
            $this->ingName = '';
            $this->ingUnit = 'und';
            $this->ingCurrentStock = '0';
            $this->ingMinStock = '5';
            $this->ingUnitCost = '0';
            $this->ingSubstitutionGroup = '';
            $this->ingAllowAsExtra = false;
            $this->ingExtraPrice = '0';
            $this->ingExtraQuantity = '1';
            $this->ingExtraCategoryIds = [];
        }

        $this->showIngredientModal = true;
    }

    public function closeIngredientModal(): void
    {
        $this->showIngredientModal = false;
    }

    public function saveIngredient(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $rules = [
            'ingName' => ['required', 'string', 'min:2', 'max:120'],
            'ingUnit' => ['required', 'in:und,g,ml'],
            'ingMinStock' => ['required', 'numeric', 'min:0'],
            'ingUnitCost' => ['required', 'numeric', 'min:0'],
            'ingSubstitutionGroup' => ['nullable', 'string', 'max:60'],
            'ingAllowAsExtra' => ['boolean'],
            'ingExtraPrice' => ['nullable', 'numeric', 'min:0'],
            'ingExtraQuantity' => ['nullable', 'numeric', 'gt:0'],
            'ingExtraCategoryIds' => ['array'],
            'ingExtraCategoryIds.*' => ['integer', 'exists:categories,id'],
        ];

        if (! $this->editingIngredientId) {
            $rules['ingCurrentStock'] = ['required', 'numeric', 'min:0'];
        }

        $validated = $this->validate($rules, [
            'ingName.required' => 'El nombre del insumo es obligatorio.',
        ]);

        $ing = $this->editingIngredientId
            ? Ingredient::findOrFail($this->editingIngredientId)
            : new Ingredient();

        $data = [
            'name' => trim($validated['ingName']),
            'unit' => $validated['ingUnit'],
            'min_stock' => round((float) $validated['ingMinStock'], 2),
            'unit_cost' => round((float) $validated['ingUnitCost'], 2),
            'substitution_group' => trim((string) ($validated['ingSubstitutionGroup'] ?? '')) !== ''
                ? mb_strtolower(trim((string) $validated['ingSubstitutionGroup']))
                : null,
            'allow_as_extra' => (bool) $validated['ingAllowAsExtra'],
            'extra_price' => $validated['ingAllowAsExtra'] ? round((float) ($validated['ingExtraPrice'] ?? 0), 2) : 0,
            'extra_quantity' => $validated['ingAllowAsExtra'] ? round((float) ($validated['ingExtraQuantity'] ?? 1), 2) : 1,
        ];

        if (! $this->editingIngredientId) {
            $data['current_stock'] = round((float) $validated['ingCurrentStock'], 2);
        }

        $ing->fill($data)->save();

        if ($ing->allow_as_extra) {
            $categoryIds = collect($validated['ingExtraCategoryIds'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            $ing->extraCategories()->sync($categoryIds);
        } else {
            $ing->extraCategories()->detach();
        }

        $this->showIngredientModal = false;
        $this->feedbackMessage = $this->editingIngredientId
            ? "Insumo «{$ing->name}» actualizado."
            : "Insumo «{$ing->name}» creado correctamente.";
        $this->dispatch('inventory-updated');
    }

    public function deleteIngredient(int $ingredientId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $ing = Ingredient::find($ingredientId);
        if ($ing) {
            $ing->delete(); // SoftDelete
            $this->feedbackMessage = "Insumo «{$ing->name}» eliminado (Kardex histórico preservado).";
            $this->dispatch('inventory-updated');
        }
    }

    // =========================================================================
    // PESTAÑA 3: CATEGORÍAS
    // =========================================================================

    public function openCategoryModal(?int $categoryId = null): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->resetValidation();
        $this->editingCategoryId = $categoryId;

        if ($categoryId) {
            $cat = Category::findOrFail($categoryId);
            $this->catName = $cat->name;
            $this->catSortOrder = (int) $cat->sort_order;
            $this->catIsActive = (bool) $cat->is_active;
        } else {
            $this->catName = '';
            $this->catSortOrder = ((int) Category::max('sort_order')) + 1;
            $this->catIsActive = true;
        }

        $this->showCategoryModal = true;
    }

    public function closeCategoryModal(): void
    {
        $this->showCategoryModal = false;
    }

    public function saveCategory(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $this->validate([
            'catName' => ['required', 'string', 'min:2', 'max:80'],
            'catSortOrder' => ['required', 'integer', 'min:0'],
            'catIsActive' => ['boolean'],
        ], [
            'catName.required' => 'El nombre de la categoría es obligatorio.',
        ]);

        $cat = $this->editingCategoryId
            ? Category::findOrFail($this->editingCategoryId)
            : new Category();

        $cat->fill([
            'name' => trim($validated['catName']),
            'sort_order' => (int) $validated['catSortOrder'],
            'is_active' => (bool) $validated['catIsActive'],
        ])->save();

        $this->showCategoryModal = false;
        $this->feedbackMessage = $this->editingCategoryId
            ? "Categoría «{$cat->name}» actualizada."
            : "Categoría «{$cat->name}» creada correctamente.";
    }

    public function deleteCategory(int $categoryId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $cat = Category::find($categoryId);
        if ($cat) {
            $cat->delete(); // SoftDelete
            $this->feedbackMessage = "Categoría «{$cat->name}» eliminada.";
        }
    }

    public function render()
    {
        $settings = BusinessSetting::current();

        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $ingredients = Ingredient::query()
            ->with('extraCategories:id,name')
            ->orderBy('name')
            ->get();

        $ingredientsById = $ingredients->keyBy('id');

        $productsQuery = Product::query()
            ->with(['category', 'recipes.ingredient'])
            ->orderBy('category_id')
            ->orderBy('name');

        if ($this->productCategoryFilter !== '') {
            $productsQuery->where('category_id', (int) $this->productCategoryFilter);
        }

        $products = $productsQuery->get()->map(function (Product $product) {
            $cost = $product->recipeCost();
            $price = (float) $product->price;
            $profit = round($price - $cost, 2);
            $margin = $price > 0 ? round(($profit / $price) * 100, 1) : 0.0;

            return [
                'model' => $product,
                'cost' => $cost,
                'profit' => $profit,
                'margin' => $margin,
            ];
        });

        // Cálculo reactivo en vivo para el modal del constructor de recetas
        $liveCost = 0.0;
        foreach ($this->recipeRows as $row) {
            $ingId = (int) ($row['ingredient_id'] ?? 0);
            $qty = (float) ($row['quantity'] ?? 0);
            if ($ingId > 0 && $qty > 0 && $ingredientsById->has($ingId)) {
                $liveCost += $qty * (float) $ingredientsById->get($ingId)->unit_cost;
            }
        }
        $liveCost = round($liveCost, 2);
        $livePrice = max(0.0, (float) ($this->productPrice !== '' ? $this->productPrice : 0));
        $liveProfit = round($livePrice - $liveCost, 2);
        $liveMargin = $livePrice > 0 ? round(($liveProfit / $livePrice) * 100, 1) : 0.0;

        $existingGroups = Ingredient::query()
            ->whereNotNull('substitution_group')
            ->distinct()
            ->orderBy('substitution_group')
            ->pluck('substitution_group');

        return view('livewire.menu-manager', [
            'settings' => $settings,
            'categories' => $categories,
            'ingredients' => $ingredients,
            'ingredientsById' => $ingredientsById,
            'products' => $products,
            'existingGroups' => $existingGroups,
            'liveProfitability' => [
                'cost' => $liveCost,
                'price' => $livePrice,
                'profit' => $liveProfit,
                'margin' => $liveMargin,
            ],
        ]);
    }
}
