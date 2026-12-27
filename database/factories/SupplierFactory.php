<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Supplier '.fake()->unique()->lastName(),
            'phone' => fake()->numerify('08##########'),
        ];
    }
}
