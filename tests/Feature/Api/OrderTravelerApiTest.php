<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTraveler;
use App\Models\Traveler;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('POST 可將旅客指派至訂單明細', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create(['pax_type' => 'adult']);
    $traveler = Traveler::factory()->create(['name_cn' => '王小明', 'passport_no' => '310000009']);

    $this->postJson("/api/v1/orders/{$order->id}/travelers", [
        'traveler_id' => $traveler->id,
        'item_id' => $item->id,
        'room_no' => '801',
        'room_type' => 'twin',
        'meal_note' => '素食',
    ])
        ->assertCreated()
        ->assertJsonPath('data.order_id', $order->id)
        ->assertJsonPath('data.room_no', '801')
        ->assertJsonPath('data.room_type', 'twin')
        ->assertJsonPath('data.room_type_label', '雙床')
        ->assertJsonPath('data.pax_type', 'adult')
        ->assertJsonPath('data.traveler.name_cn', '王小明')
        // 護照一律遮罩，不洩漏完整號碼
        ->assertJsonPath('data.traveler.passport_no', '31******9');

    $this->assertDatabaseHas('order_travelers', [
        'order_id' => $order->id,
        'traveler_id' => $traveler->id,
        'item_id' => $item->id,
        'room_no' => '801',
    ]);
});

it('PATCH 可更新 room_type 與 meal_note', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->create();
    $traveler = Traveler::factory()->create();
    $ot = OrderTraveler::factory()->create([
        'order_id' => $order->id,
        'item_id' => $item->id,
        'traveler_id' => $traveler->id,
        'room_type' => 'any',
        'meal_note' => null,
    ]);

    $this->patchJson("/api/v1/order-travelers/{$ot->id}", [
        'room_type' => 'double',
        'meal_note' => '不吃牛',
    ])
        ->assertOk()
        ->assertJsonPath('data.room_type', 'double')
        ->assertJsonPath('data.room_type_label', '大床')
        ->assertJsonPath('data.meal_note', '不吃牛');

    $this->assertDatabaseHas('order_travelers', [
        'id' => $ot->id, 'room_type' => 'double', 'meal_note' => '不吃牛',
    ]);
});

it('DELETE 移除指派回 204', function () {
    $ot = OrderTraveler::factory()->create();

    $this->deleteJson("/api/v1/order-travelers/{$ot->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('order_travelers', ['id' => $ot->id]);
});
