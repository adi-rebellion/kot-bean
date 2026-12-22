<?php

namespace Database\Factories;

use App\Models\GoExpenseMember;
use App\Models\GoSharedExpense;
use App\Models\GoTrip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoSharedExpense>
 */
class GoSharedExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'go_trip_id' => GoTrip::factory(),
            'description' => fake()->sentence(3),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'paid_by_member_id' => GoExpenseMember::factory(),
        ];
    }
}
