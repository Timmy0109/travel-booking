<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTraveler;
use App\Models\Supplier;
use App\Models\Tour;
use App\Models\Traveler;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('可建立行程', function () {
    $supplier = Supplier::factory()->create();

    $this->postJson('/api/v1/tours', [
        'group_code' => 'JP-001',
        'supplier_id' => $supplier->id,
        'destination' => '東京',
        'depart_date' => '2026-08-01',
        'days' => 5,
        'tour_type' => 'group',
        'airline' => 'CI',
    ])
        ->assertCreated()
        ->assertJsonPath('data.destination', '東京')
        ->assertJsonPath('data.depart_date', '2026-08-01')
        ->assertJsonPath('data.tour_type', 'group')
        ->assertJsonPath('data.supplier.id', $supplier->id);

    $this->assertDatabaseHas('tours', ['group_code' => 'JP-001', 'destination' => '東京']);
});

it('建立行程缺必填會驗證失敗', function () {
    $this->postJson('/api/v1/tours', [
        'destination' => '東京',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['supplier_id', 'depart_date', 'days', 'tour_type']);
});

it('可更新行程', function () {
    $tour = Tour::factory()->create(['days' => 3]);

    $this->patchJson("/api/v1/tours/{$tour->id}", ['days' => 6, 'destination' => '大阪'])
        ->assertOk()
        ->assertJsonPath('data.days', 6)
        ->assertJsonPath('data.destination', '大阪');

    $this->assertDatabaseHas('tours', ['id' => $tour->id, 'days' => 6]);
});

it('更新行程時團號不與其他團衝突（可保留自己團號）', function () {
    $tour = Tour::factory()->create(['group_code' => 'KR-001']);

    // 更新自己時帶相同團號不應視為重複
    $this->patchJson("/api/v1/tours/{$tour->id}", ['group_code' => 'KR-001', 'destination' => '首爾'])
        ->assertOk()
        ->assertJsonPath('data.group_code', 'KR-001');
});

it('可取得單筆行程', function () {
    $tour = Tour::factory()->create(['destination' => '曼谷']);

    $this->getJson("/api/v1/tours/{$tour->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $tour->id)
        ->assertJsonPath('data.destination', '曼谷')
        ->assertJsonPath('data.supplier.id', $tour->supplier_id);
});

it('出團名單回傳該團旅客', function () {
    $tour = Tour::factory()->create();
    $order = Order::factory()->create(['tour_id' => $tour->id]);
    $item = OrderItem::factory()->create(['order_id' => $order->id]);
    $traveler = Traveler::factory()->create(['name_cn' => '林大同']);

    OrderTraveler::factory()->create([
        'order_id' => $order->id,
        'item_id' => $item->id,
        'traveler_id' => $traveler->id,
    ]);

    // 另一團的旅客不應出現
    $otherOrder = Order::factory()->create();
    $otherItem = OrderItem::factory()->create(['order_id' => $otherOrder->id]);
    OrderTraveler::factory()->create([
        'order_id' => $otherOrder->id,
        'item_id' => $otherItem->id,
    ]);

    $this->getJson("/api/v1/tours/{$tour->id}/roster")
        ->assertOk()
        ->assertJsonPath('tour.id', $tour->id)
        ->assertJsonCount(1, 'roster')
        ->assertJsonPath('roster.0.order_no', $order->order_no);
});
