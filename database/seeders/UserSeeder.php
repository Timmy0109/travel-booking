<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// 建立初始登入帳號（無註冊／管理 UI，靠 seeder 或 users:create 指令產生）
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate 確保可重複執行不會重覆建立
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => '系統管理員',
                'password' => bcrypt('password'),
            ]
        );
    }
}
