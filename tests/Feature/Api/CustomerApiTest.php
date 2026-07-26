<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('未登入呼叫客人清單回 401', function () {
    $this->getJson('/api/v1/customers')->assertUnauthorized();
});

it('歸戶相似建議回 exact 與 similar', function () {
    $this->actingAs(User::factory()->create());
    Customer::factory()->create(['name' => '王小明']);
    Customer::factory()->create(['name' => '王小華']); // 與王小明編輯距離 1 → similar

    $res = $this->getJson('/api/v1/customers?q='.urlencode('王小明'))->assertOk();

    expect(collect($res->json('data.exact'))->pluck('name'))->toContain('王小明');
    expect(collect($res->json('data.similar'))->pluck('name'))->toContain('王小華');
});

it('q 空時回全部客人', function () {
    $this->actingAs(User::factory()->create());
    Customer::factory()->count(3)->create();

    $res = $this->getJson('/api/v1/customers')->assertOk();
    expect($res->json('data.items'))->toHaveCount(3);
    $res->assertJsonPath('data.exact', [])->assertJsonPath('data.similar', []);
});

it('可建立客人', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/customers', ['name' => '新客戶'])
        ->assertStatus(201)
        ->assertJsonPath('data.name', '新客戶');

    $this->assertDatabaseHas('customers', ['name' => '新客戶']);
});

it('建立客人未帶名字回 422', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/customers', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');
});
