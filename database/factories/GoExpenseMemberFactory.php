<?php

namespace Database\Factories;

use App\Models\GoExpenseMember;
use App\Models\GoTrip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoExpenseMember>
 */
class GoExpenseMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'go_trip_id' => GoTrip::factory(),
            'name' => fake()->firstName(),
        ];
    }
}
