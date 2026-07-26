<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * 定義 Order 預設狀態。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // 訂單編號：TTR26- 加補零 4 位流水號
            'order_no' => sprintf('TTR26-%04d', fake()->unique()->numberBetween(1, 9999)),
            'depart_date' => fake()->dateTimeBetween('-1 year', '+1 year')->format('Y-m-d'),
            'destination' => fake()->city(),
            'group_code' => strtoupper(fake()->bothify('??####')),
            'agency_id' => Agency::factory(),
            'agency_contact_id' => null,
            'customer_id' => Customer::factory(),
            'workflow_status_id' => null,
            // 三型人數
            'adult_qty' => fake()->numberBetween(0, 4),
            'no_bed_qty' => fake()->numberBetween(0, 2),
            'infant_qty' => fake()->numberBetween(0, 2),
            // 三型客報
            'adult_sell' => fake()->numberBetween(10000, 60000),
            'no_bed_sell' => fake()->numberBetween(8000, 50000),
            'infant_sell' => fake()->numberBetween(2000, 10000),
            // 三型 NET
            'adult_net' => fake()->numberBetween(8000, 50000),
            'no_bed_net' => fake()->numberBetween(6000, 40000),
            'infant_net' => fake()->numberBetween(1000, 8000),
            'status' => null,
            'cancelled' => false,
            'notes' => null,
        ];
    }
}
