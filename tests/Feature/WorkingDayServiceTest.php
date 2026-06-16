<?php

use App\Enums\PaymentMethod;
use App\Models\Holiday;
use App\Services\WorkingDayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

// 規則 6：transfer N=2，遇週末順延（2026-06-11 為週四）
it('規則6：匯款 +2 工作日，跨週末順延到週一', function () {
    expect(app(WorkingDayService::class)
        ->expectedSettleDate(Carbon::parse('2026-06-11'), PaymentMethod::Transfer)
        ->toDateString())->toBe('2026-06-15');
});

// 規則 6：card N=3
it('規則6：刷卡 +3 工作日', function () {
    expect(app(WorkingDayService::class)
        ->expectedSettleDate(Carbon::parse('2026-06-11'), PaymentMethod::Card)
        ->toDateString())->toBe('2026-06-16');
});

// 規則 6：遇國定假日再順延（2026-06-15 設為假日）
it('規則6：遇國定假日再順延一天', function () {
    Holiday::factory()->create(['date' => '2026-06-15', 'name' => '測試假日']);

    expect(app(WorkingDayService::class)
        ->expectedSettleDate(Carbon::parse('2026-06-11'), PaymentMethod::Transfer)
        ->toDateString())->toBe('2026-06-16');
});

// 現金當日入帳（N=0）
it('規則6：現金為當日', function () {
    expect(app(WorkingDayService::class)
        ->expectedSettleDate(Carbon::parse('2026-06-11'), PaymentMethod::Cash)
        ->toDateString())->toBe('2026-06-11');
});
