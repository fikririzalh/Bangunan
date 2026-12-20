<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'BRG-'.fake()->unique()->numerify('#####'),
            'name' => fake()->unique()->words(2, true),
            'category' => 'Umum',
            'base_unit' => 'pcs',
            'stock' => 0,
            'track_stock' => true,
        ];
    }
}
