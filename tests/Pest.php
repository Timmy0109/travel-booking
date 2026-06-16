<?php

/*
|--------------------------------------------------------------------------
| Pest 測試設定
|--------------------------------------------------------------------------
|
| Feature 測試使用 Laravel 的 TestCase（可存取應用程式容器與資料庫）；
| Unit 測試使用 PHPUnit 的純測試案例。
|
*/

pest()->extend(Tests\TestCase::class)
    // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class) // 需要操作資料庫的測試再開啟
    ->in('Feature');
