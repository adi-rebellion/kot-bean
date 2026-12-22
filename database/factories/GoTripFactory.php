<?php

namespace Database\Factories;

use App\Models\GoTrip;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GoTrip>
 */
class GoTripFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->city().' trip',
            'share_token' => Str::lower(Str::random(12)),
        ];
    }
}
