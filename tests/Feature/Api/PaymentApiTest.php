<?php

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('登記客戶收款：自動算撥款日並開立收據', function () {
    $order = Order::factory()->create();

    $this->postJson("/api/v1/orders/{$order->id}/payments", [
        'direction' => 'in',
        'counterparty' => 'customer',
        'item' => 'deposit',
        'method' => 'transfer',
        'amount' => 10000,
        'customer_paid_date' => '2026-06-11', // 週四
        'issue_receipt' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('data.expected_settle_date', '2026-06-15') // 匯款 +2 工作日跨週末
        ->assertJsonPath('data.receipt_no', 'R26-0001');

    expect($order->fresh()->receipt_issued)->toBeTrue();
});

it('列出某訂單的所有收款', function () {
    $order = Order::factory()->create();
    Payment::factory()->for($order)->count(2)->create();

    $this->getJson("/api/v1/orders/{$order->id}/payments")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
