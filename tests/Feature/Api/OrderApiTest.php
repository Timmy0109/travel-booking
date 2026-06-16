<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Staff;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('建立訂單回傳後端計算的金額（直客）', function () {
    $c = Customer::factory()->create();
    $t = Tour::factory()->create();
    $s = Staff::factory()->create();

    $this->postJson('/api/v1/orders', [
        'customer_id' => $c->id,
        'tour_id' => $t->id,
        'staff_id' => $s->id,
        'items' => [
            ['pax_type' => 'adult', 'qty' => 2, 'price_sell' => 30000, 'price_net' => 25000, 'extra_fee' => 1000, 'extra_cost' => 0],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.amounts.receivable', 61000)        // 30000×2 + 1000
        ->assertJsonPath('data.amounts.payable_supplier', 50000)  // 25000×2
        ->assertJsonPath('data.amounts.partner_commission', 0)    // 直客
        ->assertJsonPath('data.amounts.profit', 11000)
        ->assertJsonStructure(['data' => ['order_no']]);
});

it('訂單列表可用 order_no 搜尋', function () {
    Order::factory()->create(['order_no' => 'TTR26-0001']);
    Order::factory()->create(['order_no' => 'TTR26-0002']);

    $this->getJson('/api/v1/orders?search=TTR26-0001')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('可更新訂單狀態', function () {
    $order = Order::factory()->create();

    $this->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'deposit_paid'])
        ->assertOk()
        ->assertJsonPath('data.status', 'deposit_paid');
});
