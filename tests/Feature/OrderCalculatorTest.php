<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// 規則 1：應收總額 = Σ(price_sell × qty) + Σ extra_fee
it('規則1：應收總額 = Σ(price_sell×qty) + Σ extra_fee', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create(['price_sell' => 30000, 'qty' => 2, 'extra_fee' => 1000]); // 61000
    OrderItem::factory()->for($order)->create(['price_sell' => 20000, 'qty' => 1, 'extra_fee' => 500]);  // 20500

    expect($order->receivable())->toBe(81500);
});

// 規則 2：應付承辦旅行社 = Σ(price_net × qty) + Σ extra_cost（extra_cost 可為負＝收入）
it('規則2：應付旅行社含可為負的 extra_cost', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create(['price_net' => 25000, 'qty' => 2, 'extra_cost' => -500]); // 49500
    OrderItem::factory()->for($order)->create(['price_net' => 10000, 'qty' => 1, 'extra_cost' => 300]);  // 10300

    expect($order->payableSupplier())->toBe(59800);
});

// 規則 3：直客（partner_id 為 null）佣金為 0
it('規則3：直客夥伴佣金為 0', function () {
    $order = Order::factory()->create(['partner_id' => null]);
    OrderItem::factory()->for($order)->create(['price_sell' => 30000, 'price_partner' => 27000, 'qty' => 2]);

    expect($order->partnerCommission())->toBe(0);
});

// 規則 3：有夥伴時佣金 = Σ((price_sell − price_partner) × qty)
it('規則3：有夥伴時佣金 = Σ((price_sell−price_partner)×qty)', function () {
    $partner = Partner::factory()->create();
    $order = Order::factory()->create(['partner_id' => $partner->id]);
    OrderItem::factory()->for($order)->create(['price_sell' => 30000, 'price_partner' => 27000, 'qty' => 2]); // 6000
    OrderItem::factory()->for($order)->create(['price_sell' => 20000, 'price_partner' => 19000, 'qty' => 1]); // 1000

    expect($order->partnerCommission())->toBe(7000);
});

// 規則 4：真利潤 = 應收 − 應付旅行社 − 應付夥伴佣金
it('規則4：真利潤 = 應收 − 應付旅行社 − 應付佣金', function () {
    $partner = Partner::factory()->create();
    $order = Order::factory()->create(['partner_id' => $partner->id]);
    OrderItem::factory()->for($order)->create([
        'price_sell' => 30000, 'price_partner' => 27000, 'price_net' => 25000,
        'qty' => 2, 'extra_fee' => 0, 'extra_cost' => 0,
    ]);
    // 應收 60000、應付旅行社 50000、佣金 6000 → 利潤 4000
    expect($order->profit())->toBe(4000);
});

// 規則 8：取消訂單利潤計為 0
it('規則8：取消訂單利潤為 0', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Cancelled]);
    OrderItem::factory()->for($order)->create(['price_sell' => 30000, 'price_net' => 25000, 'qty' => 1]);

    expect($order->profit())->toBe(0);
});

// 規則 5：未收尾款 = 應收 − Σ payments(in, customer, 非 refund)
it('規則5：未收尾款排除退款', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create(['price_sell' => 30000, 'qty' => 2, 'extra_fee' => 0]); // 應收 60000
    Payment::factory()->for($order)->create(['direction' => 'in', 'counterparty' => 'customer', 'item' => 'deposit', 'amount' => 10000]);
    Payment::factory()->for($order)->create(['direction' => 'in', 'counterparty' => 'customer', 'item' => 'balance', 'amount' => 20000]);
    Payment::factory()->for($order)->create(['direction' => 'in', 'counterparty' => 'customer', 'item' => 'refund', 'amount' => 5000]); // 退款不算已收

    expect($order->outstandingReceivable())->toBe(30000); // 60000 − 30000
});

// 規則 5：未付餘額 = 應付旅行社 − Σ payments(out, 對象=承辦旅行社)
it('規則5：未付餘額 = 應付旅行社 − 已付旅行社', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create(['price_net' => 25000, 'qty' => 2]); // 應付 50000
    Payment::factory()->for($order)->create(['direction' => 'out', 'counterparty' => 'supplier', 'item' => 'balance', 'amount' => 20000]);

    expect($order->outstandingPayableSupplier())->toBe(30000);
});
