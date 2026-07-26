<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 初始登入帳號與對應 staff
        $this->call(UserSeeder::class);

        // 預設訂單作業流程狀態
        $this->call(WorkflowStatusSeeder::class);
    }
}
