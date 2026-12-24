<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'NT-'.fake()->unique()->numerify('######-###'),
            'customer_id' => null,
            'user_id' => User::factory(),
            'sold_at' => now(),
            'delivery_fee' => 0,
            'total' => 10000,
            'due_date' => null,
            'status' => Sale::STATUS_ACTIVE,
            'notes' => null,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(['status' => Sale::STATUS_CANCELLED]);
    }
}
