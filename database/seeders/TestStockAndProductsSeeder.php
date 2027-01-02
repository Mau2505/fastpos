<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductRecipe;
use Illuminate\Database\Seeder;

class TestStockAndProductsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Reabastecer todos los insumos existentes con stock vacío o en alerta (<= min_stock)
        $lowIngredients = Ingredient::query()->get();
        foreach ($lowIngredients as $ingredient) {
            $current = (float) $ingredient->current_stock;
            $min = (float) $ingredient->min_stock;

            if ($current <= 0 || $current <= $min) {
                $targetStock = match ($ingredient->unit) {
                    'g' => max(4000.0, round($min * 4, 2)),
                    'ml' => max(3000.0, round($min * 4, 2)),
                    default => max(60.0, round($min * 4, 2)),
                };

                $added = round($targetStock - $current, 2);
                if ($added > 0) {
                    $ingredient->current_stock = $targetStock;
                    $ingredient->save();

                    InventoryMovement::create([
                        'ingredient_id' => $ingredient->id,
                        'type' => 'purchase',
                        'quantity' => $added,
                        'stock_after' => $targetStock,
                        'order_id' => null,
                        'order_item_id' => null,
                        'reason' => 'Reabastecimiento de stock para pruebas',
                    ]);
                }
            }
        }

        // 2. Asegurar categorías principales (respetando las existentes)
        $hamburguesas = Category::firstOrCreate(['name' => 'Hamburguesas'], ['sort_order' => 1, 'is_active' => true]);
        $perros = Category::firstOrCreate(['name' => 'Perros Calientes'], ['sort_order' => 2, 'is_active' => true]);
        $salchipapas = Category::firstOrCreate(['name' => 'Salchipapas'], ['sort_order' => 3, 'is_active' => true]);
        $acompanantes = Category::firstOrCreate(['name' => 'Acompañantes'], ['sort_order' => 4, 'is_active' => true]);
        $bebidas = Category::firstOrCreate(['name' => 'Bebidas'], ['sort_order' => 5, 'is_active' => true]);

        // 3. Asegurar ingredientes base y nuevos con stock saludable
        $pan = Ingredient::firstOrCreate(['name' => 'Pan Brioche'], [
            'unit' => 'und', 'current_stock' => 60, 'min_stock' => 10, 'unit_cost' => 1200,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $carne = Ingredient::firstOrCreate(['name' => 'Carne Artesanal 150g'], [
            'unit' => 'und', 'current_stock' => 60, 'min_stock' => 10, 'unit_cost' => 4500,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 6000, 'extra_quantity' => 1,
        ]);
        $cheddar = Ingredient::firstOrCreate(['name' => 'Queso Cheddar'], [
            'unit' => 'und', 'current_stock' => 80, 'min_stock' => 10, 'unit_cost' => 1000,
            'substitution_group' => 'quesos', 'allow_as_extra' => true, 'extra_price' => 2500, 'extra_quantity' => 1,
        ]);
        $mozzarella = Ingredient::firstOrCreate(['name' => 'Queso Mozzarella'], [
            'unit' => 'und', 'current_stock' => 80, 'min_stock' => 8, 'unit_cost' => 1000,
            'substitution_group' => 'quesos', 'allow_as_extra' => true, 'extra_price' => 2500, 'extra_quantity' => 1,
        ]);
        $tomate = Ingredient::firstOrCreate(['name' => 'Tomate (rodajas)'], [
            'unit' => 'g', 'current_stock' => 4000, 'min_stock' => 300, 'unit_cost' => 8,
            'substitution_group' => 'vegetales', 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $cebolla = Ingredient::firstOrCreate(['name' => 'Cebolla Caramelizada'], [
            'unit' => 'g', 'current_stock' => 3000, 'min_stock' => 200, 'unit_cost' => 12,
            'substitution_group' => 'vegetales', 'allow_as_extra' => true, 'extra_price' => 2000, 'extra_quantity' => 40,
        ]);
        $lechuga = Ingredient::firstOrCreate(['name' => 'Lechuga Fresca'], [
            'unit' => 'g', 'current_stock' => 3000, 'min_stock' => 200, 'unit_cost' => 7,
            'substitution_group' => 'vegetales', 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $tocineta = Ingredient::firstOrCreate(['name' => 'Tocineta Ahumada'], [
            'unit' => 'g', 'current_stock' => 3000, 'min_stock' => 300, 'unit_cost' => 45,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 4000, 'extra_quantity' => 40,
        ]);
        $papas = Ingredient::firstOrCreate(['name' => 'Papas a la Francesa'], [
            'unit' => 'g', 'current_stock' => 8000, 'min_stock' => 1000, 'unit_cost' => 12,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $panPerro = Ingredient::firstOrCreate(['name' => 'Pan de Perro'], [
            'unit' => 'und', 'current_stock' => 60, 'min_stock' => 10, 'unit_cost' => 900,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $salchichaAmericana = Ingredient::firstOrCreate(['name' => 'Salchicha Americana'], [
            'unit' => 'und', 'current_stock' => 60, 'min_stock' => 10, 'unit_cost' => 2800,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 4500, 'extra_quantity' => 1,
        ]);
        $salchichaRanchera = Ingredient::firstOrCreate(['name' => 'Salchicha Ranchera'], [
            'unit' => 'g', 'current_stock' => 4000, 'min_stock' => 500, 'unit_cost' => 28,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 5000, 'extra_quantity' => 80,
        ]);
        $quesoCosteno = Ingredient::firstOrCreate(['name' => 'Queso Costeño'], [
            'unit' => 'g', 'current_stock' => 3000, 'min_stock' => 300, 'unit_cost' => 26,
            'substitution_group' => 'quesos', 'allow_as_extra' => true, 'extra_price' => 3000, 'extra_quantity' => 50,
        ]);
        $papasRipio = Ingredient::firstOrCreate(['name' => 'Papas Ripio'], [
            'unit' => 'g', 'current_stock' => 2500, 'min_stock' => 250, 'unit_cost' => 15,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $salsaPina = Ingredient::firstOrCreate(['name' => 'Salsa de Piña'], [
            'unit' => 'ml', 'current_stock' => 2500, 'min_stock' => 250, 'unit_cost' => 10,
            'substitution_group' => 'salsas', 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        // Nuevos ingredientes para platos de cocina
        $salsaBbq = Ingredient::firstOrCreate(['name' => 'Salsa BBQ'], [
            'unit' => 'ml', 'current_stock' => 2500, 'min_stock' => 400, 'unit_cost' => 12,
            'substitution_group' => 'salsas', 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $salchichaSuiza = Ingredient::firstOrCreate(['name' => 'Salchicha Suiza'], [
            'unit' => 'und', 'current_stock' => 60, 'min_stock' => 10, 'unit_cost' => 3400,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 5000, 'extra_quantity' => 1,
        ]);
        $polloDesmechado = Ingredient::firstOrCreate(['name' => 'Pollo Desmechado'], [
            'unit' => 'g', 'current_stock' => 3500, 'min_stock' => 600, 'unit_cost' => 25,
            'substitution_group' => null, 'allow_as_extra' => true, 'extra_price' => 4500, 'extra_quantity' => 80,
        ]);
        $arosCebollaIng = Ingredient::firstOrCreate(['name' => 'Aros de Cebolla (porción)'], [
            'unit' => 'und', 'current_stock' => 60, 'min_stock' => 10, 'unit_cost' => 2800,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $alitasPollo = Ingredient::firstOrCreate(['name' => 'Alitas de Pollo'], [
            'unit' => 'und', 'current_stock' => 120, 'min_stock' => 24, 'unit_cost' => 1100,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        // Nuevos ingredientes para bebidas directas
        $aguaBotellaIng = Ingredient::firstOrCreate(['name' => 'Agua en Botella'], [
            'unit' => 'und', 'current_stock' => 80, 'min_stock' => 15, 'unit_cost' => 1100,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $gaseosaPersonalIng = Ingredient::firstOrCreate(['name' => 'Gaseosa Personal'], [
            'unit' => 'und', 'current_stock' => 80, 'min_stock' => 15, 'unit_cost' => 2000,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $gaseosaLitroMedioIng = Ingredient::firstOrCreate(['name' => 'Gaseosa 1.5L'], [
            'unit' => 'und', 'current_stock' => 50, 'min_stock' => 10, 'unit_cost' => 4200,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $teFrioIng = Ingredient::firstOrCreate(['name' => 'Té Frío'], [
            'unit' => 'und', 'current_stock' => 60, 'min_stock' => 12, 'unit_cost' => 2100,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);
        $jugoNaturalIng = Ingredient::firstOrCreate(['name' => 'Jugo Natural'], [
            'unit' => 'ml', 'current_stock' => 5000, 'min_stock' => 1000, 'unit_cost' => 8,
            'substitution_group' => null, 'allow_as_extra' => false, 'extra_price' => 0, 'extra_quantity' => 1,
        ]);

        // 4. Productos de Cocina (requires_kitchen = true)
        $kitchenProducts = [
            [
                'name' => 'Hamburguesa Doble Brasa',
                'category_id' => $hamburguesas->id,
                'description' => 'Doble carne artesanal 150g a la parrilla, doble queso cheddar, tocineta ahumada, lechuga y tomate en pan brioche.',
                'price' => 28000,
                'recipes' => [
                    [$pan->id, 1, false],
                    [$carne->id, 2, false],
                    [$cheddar->id, 2, true],
                    [$tocineta->id, 40, true],
                    [$tomate->id, 40, true],
                    [$lechuga->id, 30, true],
                ],
            ],
            [
                'name' => 'Hamburguesa BBQ Tocineta',
                'category_id' => $hamburguesas->id,
                'description' => 'Carne artesanal 150g bañada en salsa BBQ ahumada, queso cheddar, tocineta crocante y cebolla caramelizada.',
                'price' => 25000,
                'recipes' => [
                    [$pan->id, 1, false],
                    [$carne->id, 1, false],
                    [$cheddar->id, 1, true],
                    [$tocineta->id, 50, true],
                    [$cebolla->id, 40, true],
                    [$salsaBbq->id, 35, true],
                ],
            ],
            [
                'name' => 'Perro Caliente Especial',
                'category_id' => $perros->id,
                'description' => 'Pan artesanal suave, salchicha americana, queso mozzarella fundido, tocineta, ripio de papa y salsa de piña.',
                'price' => 16000,
                'recipes' => [
                    [$panPerro->id, 1, false],
                    [$salchichaAmericana->id, 1, false],
                    [$mozzarella->id, 1, true],
                    [$tocineta->id, 30, true],
                    [$papasRipio->id, 30, true],
                    [$salsaPina->id, 25, true],
                ],
            ],
            [
                'name' => 'Perro Suizo',
                'category_id' => $perros->id,
                'description' => 'Salchicha suiza a la plancha, queso costeño rallado, cebolla caramelizada y ripio de papa crocante.',
                'price' => 18500,
                'recipes' => [
                    [$panPerro->id, 1, false],
                    [$salchichaSuiza->id, 1, false],
                    [$quesoCosteno->id, 45, true],
                    [$cebolla->id, 40, true],
                    [$papasRipio->id, 30, true],
                ],
            ],
            [
                'name' => 'Salchipapa Gratinada',
                'category_id' => $salchipapas->id,
                'description' => '350g de papas a la francesa, salchicha ranchera, tocineta ahumada y gratinado generoso de queso mozzarella.',
                'price' => 24000,
                'recipes' => [
                    [$papas->id, 350, false],
                    [$salchichaRanchera->id, 120, false],
                    [$mozzarella->id, 2, true],
                    [$tocineta->id, 40, true],
                ],
            ],
            [
                'name' => 'Salchipapa Mixta',
                'category_id' => $salchipapas->id,
                'description' => '350g de papas crocantes con salchicha ranchera, pollo desmechado en salsa de la casa, queso costeño y ripio.',
                'price' => 26500,
                'recipes' => [
                    [$papas->id, 350, false],
                    [$salchichaRanchera->id, 100, false],
                    [$polloDesmechado->id, 100, false],
                    [$quesoCosteno->id, 60, true],
                    [$papasRipio->id, 30, true],
                ],
            ],
            [
                'name' => 'Papas Francesas Grandes',
                'category_id' => $acompanantes->id,
                'description' => 'Porción grande de 350g de papas a la francesa doradas y crocantes para compartir.',
                'price' => 10500,
                'recipes' => [
                    [$papas->id, 350, false],
                ],
            ],
            [
                'name' => 'Aros de Cebolla',
                'category_id' => $acompanantes->id,
                'description' => 'Crujientes aros de cebolla apanados acompañados de salsa BBQ de la casa.',
                'price' => 9500,
                'recipes' => [
                    [$arosCebollaIng->id, 1, false],
                    [$salsaBbq->id, 30, true],
                ],
            ],
            [
                'name' => 'Alitas BBQ x6',
                'category_id' => $acompanantes->id,
                'description' => '6 alitas crocantes bañadas en salsa BBQ artesanal ligeramente ahumada.',
                'price' => 21000,
                'recipes' => [
                    [$alitasPollo->id, 6, false],
                    [$salsaBbq->id, 50, true],
                ],
            ],
        ];

        foreach ($kitchenProducts as $data) {
            $product = Product::firstOrCreate(
                ['name' => $data['name']],
                [
                    'category_id' => $data['category_id'],
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'is_active' => true,
                    'requires_kitchen' => true,
                ]
            );

            foreach ($data['recipes'] as [$ingredientId, $qty, $removable]) {
                ProductRecipe::firstOrCreate(
                    ['product_id' => $product->id, 'ingredient_id' => $ingredientId],
                    ['quantity' => $qty, 'is_removable' => $removable]
                );
            }
        }

        // 5. Productos de Bebidas / Directos (requires_kitchen = false)
        $directProducts = [
            [
                'name' => 'Agua en Botella',
                'category_id' => $bebidas->id,
                'description' => 'Agua pura embotellada bien fría lista para entregar.',
                'price' => 3000,
                'ingredient_id' => $aguaBotellaIng->id,
                'qty' => 1,
            ],
            [
                'name' => 'Gaseosa Personal',
                'category_id' => $bebidas->id,
                'description' => 'Gaseosa personal fría de entrega directa en barra/caja.',
                'price' => 4500,
                'ingredient_id' => $gaseosaPersonalIng->id,
                'qty' => 1,
            ],
            [
                'name' => 'Gaseosa 1.5L',
                'category_id' => $bebidas->id,
                'description' => 'Botella familiar de gaseosa 1.5 litros fría para mesa o llevar.',
                'price' => 8500,
                'ingredient_id' => $gaseosaLitroMedioIng->id,
                'qty' => 1,
            ],
            [
                'name' => 'Té Frío',
                'category_id' => $bebidas->id,
                'description' => 'Té helado sabor limón/durazno listo para servir.',
                'price' => 4800,
                'ingredient_id' => $teFrioIng->id,
                'qty' => 1,
            ],
            [
                'name' => 'Jugo Natural',
                'category_id' => $bebidas->id,
                'description' => 'Vaso de 350ml de jugo natural del día frío.',
                'price' => 6500,
                'ingredient_id' => $jugoNaturalIng->id,
                'qty' => 350,
            ],
        ];

        foreach ($directProducts as $data) {
            $product = Product::updateOrCreate(
                ['name' => $data['name']],
                [
                    'category_id' => $data['category_id'],
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'is_active' => true,
                    'requires_kitchen' => false,
                ]
            );

            ProductRecipe::firstOrCreate(
                ['product_id' => $product->id, 'ingredient_id' => $data['ingredient_id']],
                ['quantity' => $data['qty'], 'is_removable' => false]
            );
        }

        // Asegurar que bebidas base previas queden también marcadas como entrega directa
        Product::query()
            ->whereIn('name', ['Gaseosa 400ml', 'Agua 600ml'])
            ->update(['requires_kitchen' => false]);

        // Asignación lógica de Extras por Categoría (incluyendo ingredientes extra adicionales)
        $hamburguesas->extraIngredients()->syncWithoutDetaching([
            $carne->id,
            $cheddar->id,
            $mozzarella->id,
            $cebolla->id,
            $tocineta->id,
        ]);

        $perros->extraIngredients()->syncWithoutDetaching([
            $salchichaAmericana->id,
            $salchichaSuiza->id,
            $quesoCosteno->id,
            $mozzarella->id,
            $cebolla->id,
            $tocineta->id,
        ]);

        $salchipapas->extraIngredients()->syncWithoutDetaching([
            $tocineta->id,
            $salchichaRanchera->id,
            $polloDesmechado->id,
            $quesoCosteno->id,
            $cheddar->id,
            $mozzarella->id,
        ]);

        // Garantizar que bebidas y acompañantes no tengan extras de comida
        $bebidas->extraIngredients()->sync([]);
        $acompanantes->extraIngredients()->sync([]);
    }
}
