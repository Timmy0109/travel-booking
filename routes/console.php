<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 每日 02:00（Asia/Taipei）自動備份資料庫，避免重複執行
Schedule::command('backup:run')
    ->dailyAt('02:00')
    ->timezone('Asia/Taipei')
    ->withoutOverlapping();

// 每日 03:00 刪除逾保留期的護照圖檔（規則 9；號碼保留）
Schedule::command('passports:purge-images')
    ->dailyAt('03:00')
    ->timezone('Asia/Taipei')
    ->withoutOverlapping();
