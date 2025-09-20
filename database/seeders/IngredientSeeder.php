<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $beef = Ingredient::create([
            'name' => 'Beef',
            'stock_grams' => 20000, // 20kg
            'low_limit' => 10000,
        ]);
        $cheese = Ingredient::create([
            'name' => 'Cheese',
            'stock_grams' => 5000,  // 5kg
            'low_limit' => 2500,
        ]);
        $onion = Ingredient::create([
            'name' => 'Onion',
            'stock_grams' => 1000,  // 1kg
            'low_limit' => 500,
        ]);

        $burger = Product::create(['name' => 'Burger']);

        $burger->ingredients()->attach([
            $beef->id   => ['grams_per_unit' => 150],
            $cheese->id => ['grams_per_unit' => 30],
            $onion->id  => ['grams_per_unit' => 20],
        ]);
    }
}
