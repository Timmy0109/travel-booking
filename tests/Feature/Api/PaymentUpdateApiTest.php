<?php

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\WorkingDayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('PATCH 標記收款已結算', function () {
    $payment = Payment::factory()->create([
        'status' => 'pending_settle',
        'settled_date' => null,
    ]);

    $this->patchJson("/api/v1/payments/{$payment->id}", [
        'settled_date' => '2026-06-15',
        'status' => 'settled',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'settled')
        ->assertJsonPath('data.settled_date', '2026-06-15');

    expect($payment->fresh()->status->value)->toBe('settled');
});

it('PATCH 變更付款方式：依工作日重算預計撥款日', function () {
    // 一筆 in + customer 的匯款收款，原為 transfer
    $payment = Payment::factory()->create([
        'direction' => 'in',
        'counterparty' => 'customer',
        'method' => 'transfer',
        'customer_paid_date' => '2026-06-11', // 週四
    ]);

    // 把 method 由 transfer 改為 card，expected_settle_date 應重算
    $this->patchJson("/api/v1/payments/{$payment->id}", [
        'method' => 'card',
    ])->assertOk();

    // 以 WorkingDayService 算出預期值再比對，避免硬編日期／週末問題
    $expected = app(WorkingDayService::class)
        ->expectedSettleDate(Carbon::parse('2026-06-11'), PaymentMethod::Card)
        ->format('Y-m-d');

    expect($payment->fresh()->expected_settle_date->format('Y-m-d'))->toBe($expected);
});

it('GET 跨訂單收款列表可運作且支援 search／status 篩選', function () {
    $orderA = Order::factory()->create(['order_no' => 'TTR26-7001']);
    $orderB = Order::factory()->create(['order_no' => 'TTR26-7002']);

    Payment::factory()->for($orderA)->create(['status' => 'settled']);
    Payment::factory()->for($orderB)->create(['status' => 'pending_settle']);

    // 全部
    $this->getJson('/api/v1/payments')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    // 依所屬訂單 order_no 搜尋
    $this->getJson('/api/v1/payments?search=TTR26-7001')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.order.order_no', 'TTR26-7001');

    // 依結算狀態篩選
    $this->getJson('/api/v1/payments?status=settled')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'settled');
});

it('規則 5：登記客戶收款後訂單未收尾款反映已收金額', function () {
    $order = Order::factory()->create();

    // 建立一筆明細，使應收 = 30000（price_sell 30000 × qty 1）
    $order->items()->create([
        'batch_no' => 1,
        'pax_type' => 'adult',
        'qty' => 1,
        'price_sell' => 30000,
        'price_net' => 25000,
        'price_partner' => null,
        'extra_fee' => 0,
        'extra_cost' => 0,
    ]);

    // 收一筆 in + customer 的訂金 10000
    Payment::factory()->for($order)->create([
        'direction' => 'in',
        'counterparty' => 'customer',
        'item' => 'deposit',
        'amount' => 10000,
    ]);

    // 未收尾款 = 30000 − 10000 = 20000（透過 GET /orders/{id} 斷言）
    $this->getJson("/api/v1/orders/{$order->id}")
        ->assertOk()
        ->assertJsonPath('data.amounts.receivable', 30000)
        ->assertJsonPath('data.amounts.outstanding_receivable', 20000);
});
