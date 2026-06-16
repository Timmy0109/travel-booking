<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Traveler;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderTravelerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'traveler_id' => Traveler::factory(),
            'item_id' => OrderItem::factory(),
            'room_type' => 'any',
        ];
    }
}
