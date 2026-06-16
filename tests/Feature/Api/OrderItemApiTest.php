<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('PATCH 明細改 qty 連動 receivable 與 profit', function () {
    // 直客：qty=2, price_sell=30000, price_net=25000, extra_fee=1000
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create([
        'qty' => 2, 'price_sell' => 30000, 'price_net' => 25000, 'extra_fee' => 1000, 'extra_cost' => 0,
    ]);

    // qty 2 → 3：receivable = 30000×3 + 1000 = 91000；profit = 91000 − 75000 = 16000
    $this->patchJson("/api/v1/order-items/{$item->id}", ['qty' => 3])
        ->assertOk()
        ->assertJsonPath('data.amounts.receivable', 91000)
        ->assertJsonPath('data.amounts.payable_supplier', 75000)
        ->assertJsonPath('data.amounts.profit', 16000);
});

it('PATCH 明細改 price_sell 連動 receivable 與 profit', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create([
        'qty' => 2, 'price_sell' => 30000, 'price_net' => 25000, 'extra_fee' => 1000, 'extra_cost' => 0,
    ]);

    // price_sell 30000 → 35000：receivable = 35000×2 + 1000 = 71000；profit = 71000 − 50000 = 21000
    $this->patchJson("/api/v1/order-items/{$item->id}", ['price_sell' => 35000])
        ->assertOk()
        ->assertJsonPath('data.amounts.receivable', 71000)
        ->assertJsonPath('data.amounts.profit', 21000);
});

it('PATCH 明細改 price_net 連動 payable_supplier 與 profit', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create([
        'qty' => 2, 'price_sell' => 30000, 'price_net' => 25000, 'extra_fee' => 1000, 'extra_cost' => 0,
    ]);

    // price_net 25000 → 20000：payable_supplier = 20000×2 = 40000；profit = 61000 − 40000 = 21000
    $this->patchJson("/api/v1/order-items/{$item->id}", ['price_net' => 20000])
        ->assertOk()
        ->assertJsonPath('data.amounts.payable_supplier', 40000)
        ->assertJsonPath('data.amounts.profit', 21000);
});

it('PATCH 明細改 price_partner 連動 partner_commission（規則3）', function () {
    // 非直客：partner_id 有值，明細含 price_partner
    $partner = Partner::factory()->create();
    $order = Order::factory()->create(['partner_id' => $partner->id]);
    $item = OrderItem::factory()->for($order)->create([
        'qty' => 2, 'price_sell' => 30000, 'price_partner' => 29000, 'price_net' => 25000, 'extra_fee' => 0, 'extra_cost' => 0,
    ]);

    // price_partner 29000 → 28000：commission = (30000 − 28000)×2 = 4000
    // receivable = 60000；profit = 60000 − 50000 − 4000 = 6000
    $this->patchJson("/api/v1/order-items/{$item->id}", ['price_partner' => 28000])
        ->assertOk()
        ->assertJsonPath('data.amounts.partner_commission', 4000)
        ->assertJsonPath('data.amounts.profit', 6000);
});

it('POST 新增明細使 receivable 增加', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create([
        'qty' => 2, 'price_sell' => 30000, 'price_net' => 25000, 'extra_fee' => 1000, 'extra_cost' => 0,
    ]);

    // 既有 receivable = 61000，新增一筆 adult qty=1 price_sell=10000 → +10000 = 71000
    $this->postJson("/api/v1/orders/{$order->id}/items", [
        'pax_type' => 'adult', 'qty' => 1, 'price_sell' => 10000, 'price_net' => 8000, 'extra_fee' => 0, 'extra_cost' => 0,
    ])
        ->assertCreated()
        ->assertJsonPath('data.amounts.receivable', 71000)
        ->assertJsonCount(2, 'data.items');
});

it('DELETE 明細使 receivable 減少', function () {
    $order = Order::factory()->create();
    $first = OrderItem::factory()->for($order)->create([
        'qty' => 2, 'price_sell' => 30000, 'price_net' => 25000, 'extra_fee' => 1000, 'extra_cost' => 0,
    ]);
    OrderItem::factory()->for($order)->create([
        'qty' => 1, 'price_sell' => 10000, 'price_net' => 8000, 'extra_fee' => 0, 'extra_cost' => 0,
    ]);

    // 兩筆 receivable = 61000 + 10000 = 71000；刪掉第一筆後 = 10000
    $this->deleteJson("/api/v1/order-items/{$first->id}")
        ->assertOk()
        ->assertJsonPath('data.amounts.receivable', 10000)
        ->assertJsonCount(1, 'data.items');
});

it('DELETE 刪到剩最後一筆明細回 422', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create([
        'qty' => 1, 'price_sell' => 30000, 'price_net' => 25000, 'extra_fee' => 0, 'extra_cost' => 0,
    ]);

    $this->deleteJson("/api/v1/order-items/{$item->id}")
        ->assertStatus(422);

    // 明細未被刪除
    expect($order->items()->count())->toBe(1);
});

it('PATCH 訂單把 partner_id 由 null 改為某 partner 連動 partner_commission 與 profit（規則3、4）', function () {
    // 一開始為直客
    $order = Order::factory()->create(['partner_id' => null]);
    OrderItem::factory()->for($order)->create([
        'qty' => 2, 'price_sell' => 30000, 'price_partner' => 28000, 'price_net' => 25000, 'extra_fee' => 0, 'extra_cost' => 0,
    ]);

    $partner = Partner::factory()->create();

    // 設為非直客：commission = (30000 − 28000)×2 = 4000
    // receivable = 60000；payable_supplier = 50000；profit = 60000 − 50000 − 4000 = 6000
    $this->patchJson("/api/v1/orders/{$order->id}", ['partner_id' => $partner->id])
        ->assertOk()
        ->assertJsonPath('data.amounts.partner_commission', 4000)
        ->assertJsonPath('data.amounts.profit', 6000)
        ->assertJsonPath('data.is_direct', false);
});

it('PATCH 訂單切換 contract_signed 與 receipt_issued 生效', function () {
    $order = Order::factory()->create(['contract_signed' => false, 'receipt_issued' => false]);

    $this->patchJson("/api/v1/orders/{$order->id}", [
        'contract_signed' => true,
        'receipt_issued' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.contract_signed', true)
        ->assertJsonPath('data.receipt_issued', true);
});

it('PATCH 訂單可更新 staff_id 與 notes', function () {
    $order = Order::factory()->create();
    $staff = Staff::factory()->create();

    $this->patchJson("/api/v1/orders/{$order->id}", [
        'staff_id' => $staff->id,
        'notes' => '客戶要求靠窗',
    ])
        ->assertOk()
        ->assertJsonPath('data.notes', '客戶要求靠窗');

    expect($order->fresh()->staff_id)->toBe($staff->id);
});
