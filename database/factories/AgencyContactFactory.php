<?php

namespace Database\Factories;

use App\Models\Agency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AgencyContact>
 */
class AgencyContactFactory extends Factory
{
    /**
     * 定義 AgencyContact 預設狀態。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agency_id' => Agency::factory(),
            'line_name' => fake()->name(),
            'note' => null,
        ];
    }
}
