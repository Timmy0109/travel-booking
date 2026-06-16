<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

class TourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_code' => null,
            'supplier_id' => Supplier::factory(),
            'destination' => $this->faker->randomElement(['東京', '大阪', '首爾', '曼谷', '峇里島']),
            'depart_date' => $this->faker->dateTimeBetween('+1 week', '+3 months')->format('Y-m-d'),
            'days' => $this->faker->numberBetween(3, 7),
            'tour_type' => 'group',
            'airline' => 'CI',
            'itinerary_url' => null,
        ];
    }
}
