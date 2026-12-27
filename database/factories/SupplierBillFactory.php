<?php

namespace Database\Factories;

use App\Models\SupplierBill;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierBill>
 */
class SupplierBillFactory extends Factory
{
    public function definition(): array
    {
        return [
            'supplier_id' => null,
            'user_id' => User::factory(),
            'bill_date' => now()->toDateString(),
            'amount' => 1000000,
            'due_date' => null,
            'notes' => null,
            'status' => SupplierBill::STATUS_ACTIVE,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(['status' => SupplierBill::STATUS_CANCELLED]);
    }
}
