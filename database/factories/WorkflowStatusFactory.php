<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkflowStatus>
 */
class WorkflowStatusFactory extends Factory
{
    /**
     * 定義 WorkflowStatus 預設狀態。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // sort 遞增：每產生一筆自動 +1
        static $sort = 0;

        return [
            'name' => fake()->unique()->word(),
            'sort' => ++$sort,
        ];
    }
}
