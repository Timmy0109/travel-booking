<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'direction' => 'in',
            'counterparty' => 'customer',
            'item' => 'deposit',
            'method' => 'transfer',
            'channel' => '六千金旅行社',
            'amount' => 10000,
            'customer_paid_date' => now()->toDateString(),
            'expected_settle_date' => null,
            'settled_date' => null,
            'bank_fee' => 0,
            'receipt_no' => null,
            'status' => 'pending_settle',
        ];
    }
}
