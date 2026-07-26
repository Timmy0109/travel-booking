<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderExtra>
 */
class OrderExtraFactory extends Factory
{
    /**
     * 定義 OrderExtra 預設狀態。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'kind' => fake()->randomElement(['fee', 'cost']),
            'name' => fake()->word(),
            'amount' => fake()->numberBetween(100, 5000),
        ];
    }
}
