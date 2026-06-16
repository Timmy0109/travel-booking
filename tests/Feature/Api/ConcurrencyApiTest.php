<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

// D3 輕量樂觀並發：金流/明細 PATCH 帶 expected_updated_at，與現值不符回 409
it('訂單 PATCH 帶過期 expected_updated_at 回 409', function () {
    $order = Order::factory()->create();

    $this->patchJson("/api/v1/orders/{$order->id}", [
        'notes' => '改備註',
        'expected_updated_at' => '2000-01-01 00:00:00',
    ])->assertStatus(409);
});

it('訂單 PATCH 帶正確 expected_updated_at 正常更新', function () {
    $order = Order::factory()->create();

    $this->patchJson("/api/v1/orders/{$order->id}", [
        'notes' => '改備註',
        'expected_updated_at' => $order->updated_at->format('Y-m-d H:i:s'),
    ])->assertOk()->assertJsonPath('data.notes', '改備註');
});

it('明細 PATCH 帶過期 expected_updated_at 回 409', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create([
        'qty' => 1, 'price_sell' => 30000, 'price_net' => 25000,
    ]);

    $this->patchJson("/api/v1/order-items/{$item->id}", [
        'qty' => 2,
        'expected_updated_at' => '2000-01-01 00:00:00',
    ])->assertStatus(409);
});

it('收款 PATCH 帶過期 expected_updated_at 回 409', function () {
    $payment = Payment::factory()->create();

    $this->patchJson("/api/v1/payments/{$payment->id}", [
        'status' => 'settled',
        'expected_updated_at' => '2000-01-01 00:00:00',
    ])->assertStatus(409);
});

it('未帶 expected_updated_at 時仍正常更新（向後相容）', function () {
    $order = Order::factory()->create();

    $this->patchJson("/api/v1/orders/{$order->id}", ['notes' => 'x'])
        ->assertOk();
});
