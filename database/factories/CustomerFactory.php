<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'anchor_type' => 'phone',
            'line_user_id' => null,
            'phone' => $this->faker->numerify('09########'),
            'real_name' => $this->faker->name(),
            'display_name' => $this->faker->name(),
            'source' => 'LINE',
            'tags' => [],
        ];
    }
}
