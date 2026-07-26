<?php

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * 建立一組「金額已知」的三型欄位，便於斷言 calc。
 *
 * sumSell = 2*10000 + 1*9000 + 1*3000 = 32000
 * sumNet  = 2*8000  + 1*7000 + 1*2000 = 25000
 * profit  = 32000 - 25000             = 7000
 *
 * @return array<string, int>
 */
function knownMoney(): array
{
    return [
        'adult_qty' => 2, 'no_bed_qty' => 1, 'infant_qty' => 1,
        'adult_sell' => 10000, 'no_bed_sell' => 9000, 'infant_sell' => 3000,
        'adult_net' => 8000, 'no_bed_net' => 7000, 'infant_net' => 2000,
    ];
}

it('未登入呼叫訂單清單回 401', function () {
    $this->getJson('/api/v1/orders')->assertUnauthorized();
});

it('用 customer_name 建單會自動建 Customer 且 calc 正確、order_no 形如 TTRyy-0001', function () {
    $this->actingAs(User::factory()->create());

    $res = $this->postJson('/api/v1/orders', array_merge(knownMoney(), [
        'customer_name' => '王小明',
        'depart_date' => '2026-08-01',
        'destination' => '東京',
        'group_code' => 'JP0801',
    ]))->assertStatus(201);

    // 自動建立客人並掛上
    $this->assertDatabaseHas('customers', ['name' => '王小明']);
    $res->assertJsonPath('data.customer.name', '王小明');

    // 三段金流即時計算
    $res->assertJsonPath('data.calc.receivable', 32000);
    $res->assertJsonPath('data.calc.payable', 25000);
    $res->assertJsonPath('data.calc.profit', 7000);

    // 首單流水為 0001，前綴 TTR + 兩位年
    expect($res->json('data.order_no'))->toMatch('/^TTR\d{2}-0001$/');
});

it('用既有 customer_id 建單不會另建客人', function () {
    $this->actingAs(User::factory()->create());
    $customer = Customer::factory()->create(['name' => '既有客']);

    $res = $this->postJson('/api/v1/orders', array_merge(knownMoney(), [
        'customer_id' => $customer->id,
    ]))->assertStatus(201);

    $res->assertJsonPath('data.customer.id', $customer->id);
    $res->assertJsonPath('data.customer.name', '既有客');
    expect(Customer::count())->toBe(1);
});

it('兩者皆未帶客人回 422', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/orders', knownMoney())
        ->assertStatus(422)
        ->assertJsonValidationErrors(['customer_id', 'customer_name']);
});

it('PATCH 改客報欄 calc 連動更新', function () {
    $this->actingAs(User::factory()->create());

    // 大人2人：sell 10000 / net 8000 → 初始 profit = 2*(10000-8000)=4000
    $order = Order::factory()->create([
        'adult_qty' => 2, 'no_bed_qty' => 0, 'infant_qty' => 0,
        'adult_sell' => 10000, 'no_bed_sell' => 0, 'infant_sell' => 0,
        'adult_net' => 8000, 'no_bed_net' => 0, 'infant_net' => 0,
        'cancelled' => false,
    ]);

    // 改 adult_sell 15000 → receivable 30000、profit 2*(15000-8000)=14000
    $this->patchJson("/api/v1/orders/{$order->id}", ['adult_sell' => 15000])
        ->assertOk()
        ->assertJsonPath('data.adult_sell', 15000)
        ->assertJsonPath('data.calc.receivable', 30000)
        ->assertJsonPath('data.calc.profit', 14000);
});

it('取消訂單利潤歸 0', function () {
    $this->actingAs(User::factory()->create());

    $order = Order::factory()->create([
        'adult_qty' => 2, 'no_bed_qty' => 0, 'infant_qty' => 0,
        'adult_sell' => 10000, 'no_bed_sell' => 0, 'infant_sell' => 0,
        'adult_net' => 8000, 'no_bed_net' => 0, 'infant_net' => 0,
        'cancelled' => false,
    ]);

    $this->postJson("/api/v1/orders/{$order->id}/cancel", ['cancelled' => true])
        ->assertOk()
        ->assertJsonPath('data.cancelled', true)
        ->assertJsonPath('data.calc.profit', 0);
});

it('可刪除訂單', function () {
    $this->actingAs(User::factory()->create());
    $order = Order::factory()->create();

    $this->deleteJson("/api/v1/orders/{$order->id}")
        ->assertOk()
        ->assertJson(['message' => '已刪除']);

    $this->assertDatabaseMissing('orders', ['id' => $order->id]);
});

it('依 agency 篩選', function () {
    $this->actingAs(User::factory()->create());
    $agencyA = Agency::factory()->create();
    $agencyB = Agency::factory()->create();
    Order::factory()->create(['agency_id' => $agencyA->id, 'depart_date' => '2026-08-01']);
    Order::factory()->create(['agency_id' => $agencyB->id, 'depart_date' => '2026-09-01']);

    $res = $this->getJson("/api/v1/orders?agency_id={$agencyA->id}")->assertOk();
    expect($res->json('data'))->toHaveCount(1);
    $res->assertJsonPath('data.0.agency_id', $agencyA->id);
});

it('依出發日期區間篩選', function () {
    $this->actingAs(User::factory()->create());
    Order::factory()->create(['depart_date' => '2026-08-01']);
    Order::factory()->create(['depart_date' => '2026-09-01']);

    $res = $this->getJson('/api/v1/orders?date_from=2026-08-15&date_to=2026-12-31')->assertOk();
    expect($res->json('data'))->toHaveCount(1);
    $res->assertJsonPath('data.0.depart_date', '2026-09-01');
});

it('依 status 多值（逗號）篩選', function () {
    $this->actingAs(User::factory()->create());
    Order::factory()->create(['status' => '已收訂金']);
    Order::factory()->create(['status' => '已出團']);
    Order::factory()->create(['status' => '洽詢中']);

    $res = $this->getJson('/api/v1/orders?status='.urlencode('已收訂金,已出團'))->assertOk();
    expect($res->json('data'))->toHaveCount(2);
});

it('全域搜尋 q 命中客戶姓名與團號', function () {
    $this->actingAs(User::factory()->create());
    $customer = Customer::factory()->create(['name' => '陳大文']);
    Order::factory()->create([
        'customer_id' => $customer->id,
        'group_code' => 'ABC123',
        'order_no' => 'TTR26-0042',
    ]);
    Order::factory()->create(['group_code' => 'ZZZ999']);

    // 命中客戶姓名
    $res = $this->getJson('/api/v1/orders?q='.urlencode('陳大文'))->assertOk();
    expect($res->json('data'))->toHaveCount(1);
    $res->assertJsonPath('data.0.order_no', 'TTR26-0042');

    // 命中團號子字串
    $res = $this->getJson('/api/v1/orders?q=ABC')->assertOk();
    expect($res->json('data'))->toHaveCount(1);
});

it('清單預設依出發日期舊到新排序', function () {
    $this->actingAs(User::factory()->create());
    Order::factory()->create(['depart_date' => '2026-09-01']);
    Order::factory()->create(['depart_date' => '2026-07-01']);
    Order::factory()->create(['depart_date' => '2026-08-01']);

    $res = $this->getJson('/api/v1/orders')->assertOk();
    expect(collect($res->json('data'))->pluck('depart_date')->all())
        ->toBe(['2026-07-01', '2026-08-01', '2026-09-01']);
});
