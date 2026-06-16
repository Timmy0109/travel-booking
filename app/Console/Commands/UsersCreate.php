<?php

namespace App\Console\Commands;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * 建立登入帳號（無註冊／管理 UI，內部以指令建立業務帳號）。
 * 同時建立一筆對應的承辦業務（staff.user_id 指向該 user、staff.name 同 user name）。
 *
 * 用法：sail artisan users:create "王小明" wang@example.com --password=祕密
 * 未指定 --password 時預設為 password 並提示更換。
 */
class UsersCreate extends Command
{
    protected $signature = 'users:create {name : 顯示名稱} {email : 登入信箱} {--password= : 登入密碼（預設 password）}';

    protected $description = '建立登入帳號並關聯一筆承辦業務';

    public function handle(): int
    {
        $name = $this->argument('name');
        $email = $this->argument('email');

        // 信箱已存在則中止，避免重複建立
        if (User::where('email', $email)->exists()) {
            $this->error("信箱已存在：{$email}");

            return self::FAILURE;
        }

        // 未提供密碼時採預設並提示更換
        $password = $this->option('password');
        if ($password === null || $password === '') {
            $password = 'password';
            $this->warn('未指定 --password，已使用預設密碼 password，請盡速更換。');
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        // 建立對應承辦業務（staff.name 同 user name）
        Staff::create([
            'name' => $name,
            'user_id' => $user->id,
        ]);

        $this->info("已建立帳號：{$name} <{$email}>（user id={$user->id}）並關聯承辦業務。");

        return self::SUCCESS;
    }
}
