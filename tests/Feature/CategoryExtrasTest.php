<?php

namespace Tests\Feature;

use App\Livewire\MenuManager;
use App\Livewire\PosTerminal;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\FastFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FastFoodSeeder::class);
    }

    public function test_drink_without_assigned_extras_returns_empty_modifiers_hides_gear_and_adds_in_one_tap(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $gaseosa = Product::with(['category.extraIngredients', 'recipes.ingredient'])
            ->where('name', 'Gaseosa 400ml')
            ->firstOrFail();

        $this->assertSame('Bebidas', $gaseosa->category->name);
        $this->assertCount(0, $gaseosa->availableModifiers());
        $this->assertFalse($gaseosa->hasModifiers());
        $this->assertFalse($gaseosa->canShowCustomizeGear());

        $order = Order::create([
            'table_name' => 'Mesa 3',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        // En el POS NO se renderiza el botón de engranaje (customizeProduct) para la gaseosa
        $component = Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectCategory', $gaseosa->category_id)
            ->assertSee('Gaseosa 400ml')
            ->assertDontSeeHtml("customizeProduct({$gaseosa->id})");

        // Al tocar la tarjeta se agrega directamente en 1 toque sin abrir modal
        $component->call('selectProduct', $gaseosa->id)
            ->assertSet('showModifierModal', false);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $gaseosa->id,
            'quantity' => 1,
            'line_total' => 4500.00,
        ]);
    }

    public function test_burger_shows_only_extras_linked_to_hamburguesas_and_rejects_other_category_extras(): void
    {
        $mesero = User::where('email', 'mesero1@pos.local')->firstOrFail();
        $burger = Product::with(['category.extraIngredients', 'recipes.ingredient'])
            ->where('name', 'Hamburguesa Clásica')
            ->firstOrFail();

        $tocineta = Ingredient::where('name', 'Tocineta Ahumada')->firstOrFail();
        $salchichaRanchera = Ingredient::where('name', 'Salchicha Ranchera')->firstOrFail();
        $salchichaAmericana = Ingredient::where('name', 'Salchicha Americana')->firstOrFail();

        $availableNames = $burger->availableModifiers()->pluck('name')->all();

        $this->assertContains('Tocineta Ahumada', $availableNames);
        $this->assertContains('Carne Artesanal 150g', $availableNames);
        $this->assertContains('Queso Cheddar', $availableNames);
        $this->assertNotContains('Salchicha Ranchera', $availableNames);
        $this->assertNotContains('Salchicha Americana', $availableNames);
        $this->assertNotContains('Queso Costeño', $availableNames);

        $order = Order::create([
            'table_name' => 'Mesa 5',
            'status' => 'open',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $mesero->id,
        ]);

        // El modal de personalización de Hamburguesa muestra solo sus extras y NO los de Perros/Salchipapas
        $component = Livewire::actingAs($mesero)
            ->test(PosTerminal::class, ['order' => $order])
            ->call('selectProduct', $burger->id)
            ->assertSet('showModifierModal', true)
            ->assertSee('Tocineta Ahumada')
            ->assertSee('Carne Artesanal 150g')
            ->assertDontSee('Salchicha Ranchera')
            ->assertDontSee('Salchicha Americana');

        // Incluso si se intenta inyectar un extra de otra categoría en backend, se ignora y solo se aplica el permitido
        $component->call('incrementExtra', $tocineta->id)
            ->call('incrementExtra', $salchichaRanchera->id)
            ->call('incrementExtra', $salchichaAmericana->id)
            ->call('confirmAddProduct')
            ->assertSet('showModifierModal', false);

        $expectedTotal = (float) $burger->price + (float) $tocineta->extra_price;
        $this->assertEquals($expectedTotal, (float) $order->fresh()->total);

        $this->assertDatabaseHas('order_item_modifiers', [
            'type' => 'extra',
            'replacement_ingredient_id' => $tocineta->id,
        ]);
        $this->assertDatabaseMissing('order_item_modifiers', [
            'type' => 'extra',
            'replacement_ingredient_id' => $salchichaRanchera->id,
        ]);
        $this->assertDatabaseMissing('order_item_modifiers', [
            'type' => 'extra',
            'replacement_ingredient_id' => $salchichaAmericana->id,
        ]);
    }

    public function test_admin_can_assign_extra_categories_from_menu_manager(): void
    {
        $admin = User::where('email', 'admin@pos.local')->firstOrFail();
        $hamburguesas = Category::where('name', 'Hamburguesas')->firstOrFail();
        $acompanantes = Category::where('name', 'Acompañantes')->firstOrFail();
        $bebidas = Category::where('name', 'Bebidas')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(MenuManager::class)
            ->call('openIngredientModal')
            ->set('ingName', 'Salsa de Queso Fundido')
            ->set('ingUnit', 'ml')
            ->set('ingCurrentStock', '1000')
            ->set('ingMinStock', '200')
            ->set('ingUnitCost', '15')
            ->set('ingAllowAsExtra', true)
            ->set('ingExtraPrice', '3000')
            ->set('ingExtraQuantity', '50')
            ->set('ingExtraCategoryIds', [(string) $hamburguesas->id, (string) $acompanantes->id])
            ->call('saveIngredient')
            ->assertHasNoErrors();

        $papas = Product::where('name', 'Porción de Papas')->firstOrFail();
        $gaseosa = Product::where('name', 'Gaseosa 400ml')->firstOrFail();

        $this->assertContains('Salsa de Queso Fundido', $papas->availableModifiers()->pluck('name')->all());
        $this->assertCount(0, $gaseosa->availableModifiers());
        $this->assertSame(0, $bebidas->extraIngredients()->count());
    }
}
