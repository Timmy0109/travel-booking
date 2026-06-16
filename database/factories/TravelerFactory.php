<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class TravelerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'name_cn' => $this->faker->name(),
            'name_passport' => $this->faker->name(),
            'ocr_status' => 'pending',
            'data_source' => 'manual',
        ];
    }
}
