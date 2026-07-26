<?php

use App\Models\Order;
use App\Models\OrderExtra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * 建一筆基準訂單：大人1人 sell 10000 / net 8000。
 * 基準 calc → receivable 10000、payable 8000、profit 2000。
 */
function baseOrder(): Order
{
    return Order::factory()->create([
        'adult_qty' => 1, 'no_bed_qty' => 0, 'infant_qty' => 0,
        'adult_sell' => 10000, 'no_bed_sell' => 0, 'infant_sell' => 0,
        'adult_net' => 8000, 'no_bed_net' => 0, 'infant_net' => 0,
        'cancelled' => false,
    ]);
}

it('未登入呼叫明細清單回 401', function () {
    $order = baseOrder();
    $this->getJson("/api/v1/orders/{$order->id}/extras")->assertUnauthorized();
});

it('加 fee 使應收應付同增、利潤不變', function () {
    $this->actingAs(User::factory()->create());
    $order = baseOrder();

    // fee 500（代收代付、pass-through）→ receivable 10500、payable 8500、profit 仍 2000
    $this->postJson("/api/v1/orders/{$order->id}/extras", [
        'kind' => 'fee', 'name' => '簽證', 'amount' => 500,
    ])
        ->assertStatus(201)
        ->assertJsonPath('data.calc.receivable', 10500)
        ->assertJsonPath('data.calc.payable', 8500)
        ->assertJsonPath('data.calc.profit', 2000);

    $this->assertDatabaseHas('order_extras', [
        'order_id' => $order->id, 'kind' => 'fee', 'amount' => 500,
    ]);
});

it('加 cost 只減利潤、不動應收應付', function () {
    $this->actingAs(User::factory()->create());
    $order = baseOrder();

    // cost 300（自吸成本）→ profit 2000-300=1700、receivable/payable 不變
    $this->postJson("/api/v1/orders/{$order->id}/extras", [
        'kind' => 'cost', 'name' => '雜支', 'amount' => 300,
    ])
        ->assertStatus(201)
        ->assertJsonPath('data.calc.receivable', 10000)
        ->assertJsonPath('data.calc.payable', 8000)
        ->assertJsonPath('data.calc.profit', 1700);
});

it('明細 kind 非法回 422', function () {
    $this->actingAs(User::factory()->create());
    $order = baseOrder();

    $this->postJson("/api/v1/orders/{$order->id}/extras", [
        'kind' => 'bad', 'name' => 'x', 'amount' => 1,
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('kind');
});

it('可列出某訂單全部明細', function () {
    $this->actingAs(User::factory()->create());
    $order = baseOrder();
    OrderExtra::factory()->count(2)->create(['order_id' => $order->id]);

    $res = $this->getJson("/api/v1/orders/{$order->id}/extras")->assertOk();
    expect($res->json('data'))->toHaveCount(2);
});

it('可更新明細並回訂單最新 calc', function () {
    $this->actingAs(User::factory()->create());
    $order = baseOrder();
    $extra = OrderExtra::factory()->create([
        'order_id' => $order->id, 'kind' => 'fee', 'name' => 'x', 'amount' => 100,
    ]);

    // 改為 fee 800 → receivable 10800
    $this->putJson("/api/v1/order-extras/{$extra->id}", [
        'kind' => 'fee', 'name' => '改名', 'amount' => 800,
    ])
        ->assertOk()
        ->assertJsonPath('data.calc.receivable', 10800);

    $this->assertDatabaseHas('order_extras', ['id' => $extra->id, 'name' => '改名', 'amount' => 800]);
});

it('可刪除明細並回訂單最新 calc', function () {
    $this->actingAs(User::factory()->create());
    $order = baseOrder();
    $extra = OrderExtra::factory()->create([
        'order_id' => $order->id, 'kind' => 'fee', 'name' => 'x', 'amount' => 500,
    ]);

    // 刪除後 fee 消失 → receivable 回 10000
    $this->deleteJson("/api/v1/order-extras/{$extra->id}")
        ->assertOk()
        ->assertJsonPath('data.calc.receivable', 10000);

    $this->assertDatabaseMissing('order_extras', ['id' => $extra->id]);
});
