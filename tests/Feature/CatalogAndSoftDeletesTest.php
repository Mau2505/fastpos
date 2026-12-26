<?php

namespace Tests\Feature;

use App\Livewire\MenuManager;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryDeductionService;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogAndSoftDeletesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_creating_product_with_recipe_calculates_cost_and_saves_recipes(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $category = Category::where('name', 'Hamburguesas')->firstOrFail();
        $pan = Ingredient::where('name', 'Pan Brioche')->firstOrFail();             // 1200
        $carne = Ingredient::where('name', 'Carne Artesanal 150g')->firstOrFail();  // 4500
        $cheddar = Ingredient::where('name', 'Queso Cheddar')->firstOrFail();       // 1000

        Livewire::actingAs($admin)
            ->test(MenuManager::class)
            ->call('openProductModal')
            ->set('productName', 'Hamburguesa Brasa Doble')
            ->set('productCategoryId', $category->id)
            ->set('productPrice', '30000')
            ->set('productDescription', 'Doble carne artesanal y doble cheddar')
            ->set('productIsActive', true)
            ->set('recipeRows', [
                ['ingredient_id' => $pan->id, 'quantity' => 1, 'is_removable' => false],
                ['ingredient_id' => $carne->id, 'quantity' => 2, 'is_removable' => false],
                ['ingredient_id' => $cheddar->id, 'quantity' => 2, 'is_removable' => true],
            ])
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product = Product::with('recipes.ingredient')
            ->where('name', 'Hamburguesa Brasa Doble')
            ->firstOrFail();

        $this->assertSame(3, $product->recipes->count());

        // Costo exacto: 1*1200 + 2*4500 + 2*1000 = 12200
        $this->assertEquals(12200.00, $product->recipeCost());
    }

    public function test_soft_deleting_product_and_ingredient_preserves_order_and_kardex_history(): void
    {
        $papasProduct = Product::where('name', 'Porción de Papas')->firstOrFail();
        $papasIng = Ingredient::where('name', 'Papas a la Francesa')->firstOrFail();

        $order = Order::create([
            'table_name' => 'Mesa 1',
            'status' => 'open',
            'subtotal' => 7000,
            'total' => 7000,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $papasProduct->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'modifiers_price' => 0,
            'line_total' => 7000,
            'status' => 'pending',
            'inventory_deducted' => false,
        ]);

        app(InventoryDeductionService::class)->sendPendingItemsToKitchen($order);

        $movement = InventoryMovement::where('order_item_id', $item->id)->firstOrFail();

        // Soft delete de producto e ingrediente ya usados en ventas y Kardex
        $papasProduct->delete();
        $papasIng->delete();

        $this->assertSoftDeleted('products', ['id' => $papasProduct->id]);
        $this->assertSoftDeleted('ingredients', ['id' => $papasIng->id]);

        // Verificar que las relaciones históricas siguen resolviendo sin error gracias a withTrashed()
        $reloadedItem = OrderItem::with('product')->findOrFail($item->id);
        $reloadedMovement = InventoryMovement::with('ingredient')->findOrFail($movement->id);

        $this->assertNotNull($reloadedItem->product);
        $this->assertSame('Porción de Papas', $reloadedItem->product->name);

        $this->assertNotNull($reloadedMovement->ingredient);
        $this->assertSame('Papas a la Francesa', $reloadedMovement->ingredient->name);
    }

    public function test_waiter_cannot_access_menu_or_settings_routes(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();

        $this->actingAs($mesero)
            ->get(route('menu.manager'))
            ->assertRedirect(route('pos.tables'));

        $this->actingAs($mesero)
            ->get(route('settings.manager'))
            ->assertRedirect(route('pos.tables'));
    }
}
