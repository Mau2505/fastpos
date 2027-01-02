<?php

namespace Database\Seeders;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FastFoodSeeder extends Seeder
{
    public function run(): void
    {
        $demoUsers = [
            ['email' => 'admin@pos.local', 'name' => 'Dueña Admin', 'role' => 'admin', 'pin' => '1111'],
            ['email' => 'cajera@pos.local', 'name' => 'Cajera', 'role' => 'cajero', 'pin' => '2222'],
            ['email' => 'mesero1@pos.local', 'name' => 'Mesero 1', 'role' => 'mesero', 'pin' => '3333'],
            ['email' => 'cocina@fastpos.local', 'name' => 'Cocina', 'role' => 'cocina', 'pin' => '4444'],
        ];

        foreach ($demoUsers as $userData) {
            $existing = User::where('email', $userData['email'])->first();
            if ($existing) {
                $updates = [
                    'name' => $userData['name'],
                    'role' => $userData['role'],
                ];

                if (! $existing->pin_hash) {
                    $updates['pin_hash'] = Hash::make($userData['pin']);
                }

                $existing->forceFill($updates)->save();
            } else {
                User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'role' => $userData['role'],
                    'password' => bcrypt('password'),
                    'pin_hash' => Hash::make($userData['pin']),
                    'is_active' => true,
                ]);
            }
        }

        BusinessSetting::firstOrCreate(
            ['id' => 1],
            [
                'business_name' => 'La Estiba Fast Food',
                'logo_path' => null,
                'currency_symbol' => '$',
                'currency_code' => 'COP',
                'total_tables' => 12,
            ]
        );

        // Categorías base + catálogo variado
        $hamburguesas = Category::firstOrCreate(['name' => 'Hamburguesas'], ['sort_order' => 1, 'is_active' => true]);
        $perros = Category::firstOrCreate(['name' => 'Perros Calientes'], ['sort_order' => 2, 'is_active' => true]);
        $salchipapas = Category::firstOrCreate(['name' => 'Salchipapas'], ['sort_order' => 3, 'is_active' => true]);
        $acompanantes = Category::firstOrCreate(['name' => 'Acompañantes'], ['sort_order' => 4, 'is_active' => true]);
        $bebidas = Category::firstOrCreate(['name' => 'Bebidas'], ['sort_order' => 5, 'is_active' => true]);
        $bebidasJugos = Category::firstOrCreate(['name' => 'Bebidas y Jugos'], ['sort_order' => 6, 'is_active' => true]);
        $postres = Category::firstOrCreate(['name' => 'Postres'], ['sort_order' => 7, 'is_active' => true]);

        // Ingredientes base (Sprint 0)
        $pan = Ingredient::firstOrCreate(['name' => 'Pan Brioche'], [
            'unit' => 'und', 'current_stock' => 25, 'min_stock' => 10, 'unit_cost' => 1200,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $carne = Ingredient::firstOrCreate(['name' => 'Carne Artesanal 150g'], [
            'unit' => 'und', 'current_stock' => 12, 'min_stock' => 10, 'unit_cost' => 4500,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 6000, 'extra_quantity' => 1,
        ]);

        $cheddar = Ingredient::firstOrCreate(['name' => 'Queso Cheddar'], [
            'unit' => 'und', 'current_stock' => 30, 'min_stock' => 10, 'unit_cost' => 1000,
            'substitution_group' => 'quesos', 'allow_as_extra' => true, 'extra_price' => 2500, 'extra_quantity' => 1,
        ]);

        $mozzarella = Ingredient::firstOrCreate(['name' => 'Queso Mozzarella'], [
            'unit' => 'und', 'current_stock' => 20, 'min_stock' => 8, 'unit_cost' => 1000,
            'substitution_group' => 'quesos', 'allow_as_extra' => true, 'extra_price' => 2500, 'extra_quantity' => 1,
        ]);

        $tomate = Ingredient::firstOrCreate(['name' => 'Tomate (rodajas)'], [
            'unit' => 'g', 'current_stock' => 1000, 'min_stock' => 300, 'unit_cost' => 8,
            'substitution_group' => 'vegetales', 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $cebolla = Ingredient::firstOrCreate(['name' => 'Cebolla Caramelizada'], [
            'unit' => 'g', 'current_stock' => 800, 'min_stock' => 200, 'unit_cost' => 12,
            'substitution_group' => 'vegetales', 'allow_as_extra' => true, 'extra_price' => 2000, 'extra_quantity' => 40,
        ]);

        $lechuga = Ingredient::firstOrCreate(['name' => 'Lechuga Fresca'], [
            'unit' => 'g', 'current_stock' => 600, 'min_stock' => 200, 'unit_cost' => 7,
            'substitution_group' => 'vegetales', 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $tocineta = Ingredient::firstOrCreate(['name' => 'Tocineta Ahumada'], [
            'unit' => 'g', 'current_stock' => 450, 'min_stock' => 300, 'unit_cost' => 45,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 4000, 'extra_quantity' => 40,
        ]);

        $papas = Ingredient::firstOrCreate(['name' => 'Papas a la Francesa'], [
            'unit' => 'g', 'current_stock' => 3000, 'min_stock' => 1000, 'unit_cost' => 12,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $gaseosa = Ingredient::firstOrCreate(['name' => 'Gaseosa 400ml'], [
            'unit' => 'und', 'current_stock' => 24, 'min_stock' => 8, 'unit_cost' => 2200,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        // Ingredientes adicionales (catálogo variado)
        $panPerro = Ingredient::firstOrCreate(['name' => 'Pan de Perro'], [
            'unit' => 'und', 'current_stock' => 30, 'min_stock' => 10, 'unit_cost' => 900,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $salchichaAmericana = Ingredient::firstOrCreate(['name' => 'Salchicha Americana'], [
            'unit' => 'und', 'current_stock' => 25, 'min_stock' => 10, 'unit_cost' => 2800,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 4500, 'extra_quantity' => 1,
        ]);

        $salchichaRanchera = Ingredient::firstOrCreate(['name' => 'Salchicha Ranchera'], [
            'unit' => 'g', 'current_stock' => 1800, 'min_stock' => 500, 'unit_cost' => 28,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 5000, 'extra_quantity' => 80,
        ]);

        $quesoCosteno = Ingredient::firstOrCreate(['name' => 'Queso Costeño'], [
            'unit' => 'g', 'current_stock' => 1200, 'min_stock' => 300, 'unit_cost' => 26,
            'substitution_group' => 'quesos', 'allow_as_extra' => true, 'extra_price' => 3000, 'extra_quantity' => 50,
        ]);

        $papasRipio = Ingredient::firstOrCreate(['name' => 'Papas Ripio'], [
            'unit' => 'g', 'current_stock' => 900, 'min_stock' => 250, 'unit_cost' => 15,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $salsaPina = Ingredient::firstOrCreate(['name' => 'Salsa de Piña'], [
            'unit' => 'ml', 'current_stock' => 1000, 'min_stock' => 250, 'unit_cost' => 10,
            'substitution_group' => 'salsas', 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $agua = Ingredient::firstOrCreate(['name' => 'Agua 600ml'], [
            'unit' => 'und', 'current_stock' => 30, 'min_stock' => 10, 'unit_cost' => 1200,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        Ingredient::firstOrCreate(['name' => 'Jugo Natural'], [
            'unit' => 'ml', 'current_stock' => 4000, 'min_stock' => 1000, 'unit_cost' => 8,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        $brownieIng = Ingredient::firstOrCreate(['name' => 'Brownie con Helado'], [
            'unit' => 'und', 'current_stock' => 15, 'min_stock' => 5, 'unit_cost' => 3800,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        // Productos base y sus recetas
        $clasica = Product::firstOrCreate(['name' => 'Hamburguesa Clásica'], [
            'category_id' => $hamburguesas->id,
            'description' => 'Pan brioche, carne artesanal 150g, queso cheddar, tomate y lechuga fresca.',
            'price' => 18000,
            'is_active' => true,
        ]);

        foreach ([
            [$pan->id, 1, false],
            [$carne->id, 1, false],
            [$cheddar->id, 1, true],
            [$tomate->id, 40, true],
            [$lechuga->id, 30, true],
        ] as [$ingredientId, $qty, $removable]) {
            ProductRecipe::firstOrCreate(
                ['product_id' => $clasica->id, 'ingredient_id' => $ingredientId],
                ['quantity' => $qty, 'is_removable' => $removable]
            );
        }

        $laEstiba = Product::firstOrCreate(['name' => 'Hamburguesa La Estiba'], [
            'category_id' => $hamburguesas->id,
            'description' => 'Nuestra insignia: carne artesanal 150g, doble queso cheddar, tocineta ahumada, cebolla caramelizada y tomate.',
            'price' => 24000,
            'is_active' => true,
        ]);

        foreach ([
            [$pan->id, 1, false],
            [$carne->id, 1, false],
            [$cheddar->id, 2, true],
            [$tocineta->id, 40, true],
            [$cebolla->id, 40, true],
            [$tomate->id, 40, true],
        ] as [$ingredientId, $qty, $removable]) {
            ProductRecipe::firstOrCreate(
                ['product_id' => $laEstiba->id, 'ingredient_id' => $ingredientId],
                ['quantity' => $qty, 'is_removable' => $removable]
            );
        }

        $porcionPapas = Product::firstOrCreate(['name' => 'Porción de Papas'], [
            'category_id' => $acompanantes->id,
            'description' => '200g de papas a la francesa crocantes con sal de la casa.',
            'price' => 7000,
            'is_active' => true,
        ]);

        ProductRecipe::firstOrCreate(
            ['product_id' => $porcionPapas->id, 'ingredient_id' => $papas->id],
            ['quantity' => 200, 'is_removable' => false]
        );

        $bebidaGaseosa = Product::firstOrCreate(['name' => 'Gaseosa 400ml'], [
            'category_id' => $bebidas->id,
            'description' => 'Bebida refrescante fría 400ml.',
            'price' => 4500,
            'is_active' => true,
            'requires_kitchen' => false,
        ]);

        ProductRecipe::firstOrCreate(
            ['product_id' => $bebidaGaseosa->id, 'ingredient_id' => $gaseosa->id],
            ['quantity' => 1, 'is_removable' => false]
        );

        // Productos adicionales (catálogo variado)
        $perroEspecial = Product::firstOrCreate(['name' => 'Perro Especial'], [
            'category_id' => $perros->id,
            'description' => 'Pan artesanal, salchicha americana, queso costeño rallado, ripio de papa y salsa de piña.',
            'price' => 15000,
            'is_active' => true,
        ]);

        foreach ([
            [$panPerro->id, 1, false],
            [$salchichaAmericana->id, 1, false],
            [$quesoCosteno->id, 40, true],
            [$papasRipio->id, 30, true],
            [$salsaPina->id, 25, true],
        ] as [$ingredientId, $qty, $removable]) {
            ProductRecipe::firstOrCreate(
                ['product_id' => $perroEspecial->id, 'ingredient_id' => $ingredientId],
                ['quantity' => $qty, 'is_removable' => $removable]
            );
        }

        $salchipapaRanchera = Product::firstOrCreate(['name' => 'Salchipapa Ranchera'], [
            'category_id' => $salchipapas->id,
            'description' => '300g de papas a la francesa, salchicha ranchera dorada, queso costeño y tocineta ahumada.',
            'price' => 22000,
            'is_active' => true,
        ]);

        foreach ([
            [$papas->id, 300, false],
            [$salchichaRanchera->id, 120, false],
            [$quesoCosteno->id, 60, true],
            [$tocineta->id, 40, true],
        ] as [$ingredientId, $qty, $removable]) {
            ProductRecipe::firstOrCreate(
                ['product_id' => $salchipapaRanchera->id, 'ingredient_id' => $ingredientId],
                ['quantity' => $qty, 'is_removable' => $removable]
            );
        }

        $aguaProducto = Product::firstOrCreate(['name' => 'Agua 600ml'], [
            'category_id' => $bebidasJugos->id,
            'description' => 'Botella de agua pura fría 600ml.',
            'price' => 3500,
            'is_active' => true,
            'requires_kitchen' => false,
        ]);

        ProductRecipe::firstOrCreate(
            ['product_id' => $aguaProducto->id, 'ingredient_id' => $agua->id],
            ['quantity' => 1, 'is_removable' => false]
        );

        $brownieProducto = Product::firstOrCreate(['name' => 'Brownie con Helado'], [
            'category_id' => $postres->id,
            'description' => 'Brownie tibio de chocolate artesanal acompañado de bola de helado de vainilla.',
            'price' => 9500,
            'is_active' => true,
        ]);

        ProductRecipe::firstOrCreate(
            ['product_id' => $brownieProducto->id, 'ingredient_id' => $brownieIng->id],
            ['quantity' => 1, 'is_removable' => false]
        );

        // Asignación lógica de Extras por Categoría (evita ofrecer extras de comida en bebidas o raciones simples)
        $hamburguesas->extraIngredients()->sync([
            $carne->id,
            $cheddar->id,
            $mozzarella->id,
            $cebolla->id,
            $tocineta->id,
        ]);

        $perros->extraIngredients()->sync([
            $salchichaAmericana->id,
            $quesoCosteno->id,
            $mozzarella->id,
            $cebolla->id,
            $tocineta->id,
        ]);

        $salchipapas->extraIngredients()->sync([
            $tocineta->id,
            $salchichaRanchera->id,
            $quesoCosteno->id,
            $cheddar->id,
            $mozzarella->id,
        ]);

        // Bebidas, Acompañantes y Postres sin extras de comida
        $acompanantes->extraIngredients()->sync([]);
        $bebidas->extraIngredients()->sync([]);
        $bebidasJugos->extraIngredients()->sync([]);
        $postres->extraIngredients()->sync([]);
    }
}
