<?php

use App\Models\Agency;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('未登入呼叫旅行社清單回 401', function () {
    $this->getJson('/api/v1/agencies')->assertUnauthorized();
});

it('可建立旅行社並落庫', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/agencies', ['name' => '大興旅行社', 'note' => '主力供應商'])
        ->assertStatus(201)
        ->assertJsonPath('data.name', '大興旅行社');

    $this->assertDatabaseHas('agencies', ['name' => '大興旅行社', 'note' => '主力供應商']);
});

it('完全同名再建回 422 且不新增', function () {
    $this->actingAs(User::factory()->create());
    Agency::factory()->create(['name' => '大興旅行社']);

    $this->postJson('/api/v1/agencies', ['name' => '大興旅行社'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');

    // 仍只有一筆
    expect(Agency::where('name', '大興旅行社')->count())->toBe(1);
});

it('清單帶 q 回傳 exact 與 similar', function () {
    $this->actingAs(User::factory()->create());
    Agency::factory()->create(['name' => '大興旅行社']);
    Agency::factory()->create(['name' => '雄獅旅遊']);

    // 搜「大興旅行」：非完全相同但為子字串 → 落在 similar
    $res = $this->getJson('/api/v1/agencies?q='.urlencode('大興旅行'))
        ->assertOk();

    $res->assertJsonPath('data.exact', []);
    expect(collect($res->json('data.similar'))->pluck('name'))->toContain('大興旅行社');
    // items 一律回全部
    expect($res->json('data.items'))->toHaveCount(2);
});

it('清單帶完全同名 q 命中 exact', function () {
    $this->actingAs(User::factory()->create());
    Agency::factory()->create(['name' => '大興旅行社']);

    $res = $this->getJson('/api/v1/agencies?q='.urlencode('大興旅行社'))
        ->assertOk();

    expect(collect($res->json('data.exact'))->pluck('name'))->toContain('大興旅行社');
});

it('可更新旅行社', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create(['name' => '大興旅行社']);

    $this->putJson("/api/v1/agencies/{$agency->id}", ['name' => '大興國際旅行社'])
        ->assertOk()
        ->assertJsonPath('data.name', '大興國際旅行社');

    $this->assertDatabaseHas('agencies', ['id' => $agency->id, 'name' => '大興國際旅行社']);
});

it('更新為他社同名回 422', function () {
    $this->actingAs(User::factory()->create());
    Agency::factory()->create(['name' => '雄獅旅遊']);
    $agency = Agency::factory()->create(['name' => '大興旅行社']);

    // 改成已被別人用的名字 → 422
    $this->putJson("/api/v1/agencies/{$agency->id}", ['name' => '雄獅旅遊'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('更新自己同名不算衝突', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create(['name' => '大興旅行社']);

    // 沿用自己的名字（僅改 note）→ 不應觸發唯一衝突
    $this->putJson("/api/v1/agencies/{$agency->id}", ['name' => '大興旅行社', 'note' => '備註'])
        ->assertOk();
});

it('可刪除旅行社', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();

    $this->deleteJson("/api/v1/agencies/{$agency->id}")
        ->assertOk()
        ->assertJson(['message' => '已刪除']);

    $this->assertDatabaseMissing('agencies', ['id' => $agency->id]);
});

it('有訂單的旅行社禁刪回 409 且仍在', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();
    // 建一筆引用此旅行社的訂單（factory 會自動建 customer）
    Order::factory()->create(['agency_id' => $agency->id]);

    $this->deleteJson("/api/v1/agencies/{$agency->id}")
        ->assertStatus(409)
        ->assertJson(['message' => '此旅行社已有訂單，不可刪除']);

    // 參照保護：旅行社仍在
    $this->assertDatabaseHas('agencies', ['id' => $agency->id]);
});
