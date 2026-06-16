<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'batch_no' => '1',
            'pax_type' => 'adult',
            'qty' => 1,
            'price_sell' => 30000,
            'price_partner' => null,
            'price_net' => 25000,
            'extra_fee' => 0,
            'extra_cost' => 0,
            'note' => null,
        ];
    }
}
