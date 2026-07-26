<?php

use App\Models\Order;
use App\Models\OrderExtra;
use App\Services\OrderCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * 建立一筆單價／人數／取消旗標可控的訂單。
 *
 * @param  array<string, mixed>  $overrides
 */
function makeOrder(array $overrides = []): Order
{
    return Order::factory()->create(array_merge([
        // 三型客報
        'adult_sell' => 30000,
        'no_bed_sell' => 20000,
        'infant_sell' => 5000,
        // 三型 NET
        'adult_net' => 25000,
        'no_bed_net' => 18000,
        'infant_net' => 3000,
        // 三型人數
        'adult_qty' => 1,
        'no_bed_qty' => 0,
        'infant_qty' => 0,
        'cancelled' => false,
    ], $overrides));
}

it('三型都計：大人／不佔床／嬰兒各有差價，應收／應付／利潤皆計入', function () {
    // 大人：客報 30000 NET 25000 ×2 → 賣 60000 淨 50000
    // 不佔：客報 20000 NET 18000 ×1 → 賣 20000 淨 18000
    // 嬰兒：客報 5000  NET 3000  ×1 → 賣 5000  淨 3000
    $order = makeOrder([
        'adult_qty' => 2,
        'no_bed_qty' => 1,
        'infant_qty' => 1,
    ]);

    $result = (new OrderCalculator)->calculate($order);

    // sumSell = 60000 + 20000 + 5000 = 85000
    // sumNet  = 50000 + 18000 + 3000 = 71000
    expect($result['receivable'])->toBe(85000)
        ->and($result['payable'])->toBe(71000)
        ->and($result['profit'])->toBe(14000); // 85000 - 71000
});

it('嬰兒差價一定計入：只有嬰兒有人數時利潤仍正確', function () {
    // 大人／不佔有差價但人數 0（不應計入）；只有嬰兒 ×2 有人數
    $order = makeOrder([
        'adult_qty' => 0,
        'no_bed_qty' => 0,
        'infant_sell' => 5000,
        'infant_net' => 3000,
        'infant_qty' => 2,
    ]);

    $result = (new OrderCalculator)->calculate($order);

    // 只計嬰兒：賣 10000、淨 6000、利潤 4000
    expect($result['receivable'])->toBe(10000)
        ->and($result['payable'])->toBe(6000)
        ->and($result['profit'])->toBe(4000);
});

it('fee 兩邊同增、利潤不變', function () {
    // 基準：大人 ×1，賣 30000 淨 25000 利潤 5000
    $order = makeOrder();

    $base = (new OrderCalculator)->calculate($order);
    expect($base['receivable'])->toBe(30000)
        ->and($base['payable'])->toBe(25000)
        ->and($base['profit'])->toBe(5000);

    // 加一筆代收代付 fee 2000
    OrderExtra::factory()->create([
        'order_id' => $order->id,
        'kind' => 'fee',
        'amount' => 2000,
    ]);

    // 重新取一顆乾淨的 model，避免關聯快取
    $result = (new OrderCalculator)->calculate($order->fresh());

    // 應收 +fee、應付 +fee、利潤不動
    expect($result['receivable'])->toBe(32000)
        ->and($result['payable'])->toBe(27000)
        ->and($result['profit'])->toBe(5000);
});

it('cost 只扣利潤：應收／應付不變、利潤 −cost', function () {
    $order = makeOrder();

    // 加一筆自吸成本 cost 2000
    OrderExtra::factory()->create([
        'order_id' => $order->id,
        'kind' => 'cost',
        'amount' => 2000,
    ]);

    $result = (new OrderCalculator)->calculate($order->fresh());

    // 應收／應付不受 cost 影響；利潤 5000 - 2000 = 3000
    expect($result['receivable'])->toBe(30000)
        ->and($result['payable'])->toBe(25000)
        ->and($result['profit'])->toBe(3000);
});

it('fee 與 cost 混合時各自作用正確', function () {
    $order = makeOrder();

    OrderExtra::factory()->create([
        'order_id' => $order->id,
        'kind' => 'fee',
        'amount' => 2000,
    ]);
    OrderExtra::factory()->create([
        'order_id' => $order->id,
        'kind' => 'cost',
        'amount' => 1500,
    ]);

    $result = (new OrderCalculator)->calculate($order->fresh());

    // 應收 30000+2000、應付 25000+2000、利潤 5000-1500
    expect($result['receivable'])->toBe(32000)
        ->and($result['payable'])->toBe(27000)
        ->and($result['profit'])->toBe(3500);
});

it('取消單利潤恆 0：不論客報／NET／extras', function () {
    $order = makeOrder(['cancelled' => true]);

    // 即使有 fee 與 cost，利潤仍為 0
    OrderExtra::factory()->create([
        'order_id' => $order->id,
        'kind' => 'fee',
        'amount' => 2000,
    ]);
    OrderExtra::factory()->create([
        'order_id' => $order->id,
        'kind' => 'cost',
        'amount' => 1500,
    ]);

    $result = (new OrderCalculator)->calculate($order->fresh());

    // 利潤歸 0；應收／應付仍照常計算（含 fee）
    expect($result['profit'])->toBe(0)
        ->and($result['receivable'])->toBe(32000)
        ->and($result['payable'])->toBe(27000);
});

it('空 extras：sumFee 與 sumCost 皆為 0', function () {
    $order = makeOrder();

    // 完全不建任何 extra
    expect($order->extras()->count())->toBe(0);

    $result = (new OrderCalculator)->calculate($order);

    expect($result['receivable'])->toBe(30000)
        ->and($result['payable'])->toBe(25000)
        ->and($result['profit'])->toBe(5000);
});

it('大額不溢位：數十萬單價 × 多人結果仍為正確 int', function () {
    // 大人單價 50 萬 ×10，皆在 MySQL INT（21 億上限）內
    $order = makeOrder([
        'adult_sell' => 500000,
        'adult_net' => 400000,
        'adult_qty' => 10,
        'no_bed_qty' => 0,
        'infant_qty' => 0,
    ]);

    $result = (new OrderCalculator)->calculate($order);

    expect($result['receivable'])->toBe(5000000)
        ->and($result['payable'])->toBe(4000000)
        ->and($result['profit'])->toBe(1000000)
        ->and($result['receivable'])->toBeInt()
        ->and($result['profit'])->toBeInt();
});

it('calculate 回傳含 paid／unpaid_balance／unpaid_agency 且皆為 null（區塊3 佔位）', function () {
    $order = makeOrder();

    $result = (new OrderCalculator)->calculate($order);

    expect($result)->toHaveKeys(['paid', 'unpaid_balance', 'unpaid_agency'])
        ->and($result['paid'])->toBeNull()
        ->and($result['unpaid_balance'])->toBeNull()
        ->and($result['unpaid_agency'])->toBeNull();
});
