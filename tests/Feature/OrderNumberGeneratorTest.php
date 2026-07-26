<?php

use App\Models\Order;
use App\Services\OrderNumberGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** 當年兩位年（末兩位），例如 2026 → "26"。 */
function currentYy(): string
{
    return Carbon::now()->format('y');
}

it('空庫時回當年首號 0001', function () {
    $yy = currentYy();

    expect(app(OrderNumberGenerator::class)->next())->toBe("TTR{$yy}-0001");
});

it('已有該年最大流水 0003 時回 0004', function () {
    $yy = currentYy();
    Order::factory()->create(['order_no' => "TTR{$yy}-0003"]);

    expect(app(OrderNumberGenerator::class)->next())->toBe("TTR{$yy}-0004");
});

it('取該年最大流水 +1（非最後建立者）', function () {
    $yy = currentYy();
    // 故意讓建立順序與流水大小不一致，確認取的是「最大值」而非「最後一筆」
    Order::factory()->create(['order_no' => "TTR{$yy}-0005"]);
    Order::factory()->create(['order_no' => "TTR{$yy}-0002"]);

    expect(app(OrderNumberGenerator::class)->next())->toBe("TTR{$yy}-0006");
});

it('跨年重置：去年有 0009，今年仍回當年 0001', function () {
    $now = Carbon::create(2026, 3, 1, 12, 0, 0);
    $lastYy = $now->copy()->subYear()->format('y'); // "25"

    // 去年建了 TTR25-0009
    Order::factory()->create(['order_no' => "TTR{$lastYy}-0009"]);

    // 指定「今年」產號 → 該年前綴無資料，從 0001 起
    expect(app(OrderNumberGenerator::class)->next($now))->toBe('TTR26-0001');
});

it('可傳入 Carbon 指定年份決定前綴', function () {
    // 指定 2030 年 → 前綴 TTR30-
    $asOf = Carbon::create(2030, 12, 31, 23, 59, 59);

    expect(app(OrderNumberGenerator::class)->next($asOf))->toBe('TTR30-0001');
});

it('補零固定 4 位（0001 與 0042）', function () {
    $yy = currentYy();

    // 首號補零 4 位
    expect(app(OrderNumberGenerator::class)->next())->toBe("TTR{$yy}-0001");

    // 既有 0041 → 下一號 0042，確認兩位數以上也補零至 4 位
    Order::factory()->create(['order_no' => "TTR{$yy}-0041"]);
    expect(app(OrderNumberGenerator::class)->next())->toBe("TTR{$yy}-0042");
});

it('不同年份的既有訂單不互相干擾', function () {
    // 去年 TTR25 與今年 TTR26 各有資料，今年產號只看 TTR26 前綴
    Order::factory()->create(['order_no' => 'TTR25-0100']);
    Order::factory()->create(['order_no' => 'TTR26-0007']);

    $asOf = Carbon::create(2026, 6, 1, 0, 0, 0);
    expect(app(OrderNumberGenerator::class)->next($asOf))->toBe('TTR26-0008');
});
