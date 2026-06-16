<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Staff;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_no' => 'TTR26-'.str_pad((string) $this->faker->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'customer_id' => Customer::factory(),
            'tour_id' => Tour::factory(),
            'staff_id' => Staff::factory(),
            'partner_id' => null, // 預設直客
            'status' => 'inquiry',
            'contract_signed' => false,
            'receipt_issued' => false,
            'notes' => null,
        ];
    }
}
