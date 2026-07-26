<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('登入成功回傳使用者', function () {
    // 模擬來自前端（stateful）的請求，Sanctum 才會啟用 session
    config(['sanctum.stateful' => ['localhost:5173']]);
    User::factory()->create(['email' => 'a@b.com']); // UserFactory 預設密碼 password

    $this->postJson('/api/v1/login', ['email' => 'a@b.com', 'password' => 'password'], ['Origin' => 'http://localhost:5173'])
        ->assertOk()
        ->assertJsonPath('data.email', 'a@b.com');
});

it('密碼錯誤回 422', function () {
    User::factory()->create(['email' => 'a@b.com']);

    $this->postJson('/api/v1/login', ['email' => 'a@b.com', 'password' => 'wrong'])
        ->assertStatus(422);
});

it('未登入存取受保護路由回 401', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();
});

it('已登入可取得自身資訊', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});

it('已登入可登出', function () {
    // logout 會呼叫 $request->session()，需為 stateful 請求（Origin + sanctum.stateful）才有 session store
    config(['sanctum.stateful' => ['localhost:5173']]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/logout', [], ['Origin' => 'http://localhost:5173'])
        ->assertOk()
        ->assertJson(['message' => '已登出']);
});

it('記住我=true 會種 remember cookie', function () {
    config(['sanctum.stateful' => ['localhost:5173']]);
    User::factory()->create(['email' => 'a@b.com']);

    $res = $this->postJson(
        '/api/v1/login',
        ['email' => 'a@b.com', 'password' => 'password', 'remember' => true],
        ['Origin' => 'http://localhost:5173']
    )->assertOk();

    $names = collect($res->headers->getCookies())->map->getName();
    expect($names->contains(fn ($n) => str_starts_with($n, 'remember_web')))->toBeTrue();
});

it('記住我=false 不種 remember cookie', function () {
    config(['sanctum.stateful' => ['localhost:5173']]);
    User::factory()->create(['email' => 'a@b.com']);

    $res = $this->postJson(
        '/api/v1/login',
        ['email' => 'a@b.com', 'password' => 'password', 'remember' => false],
        ['Origin' => 'http://localhost:5173']
    )->assertOk();

    $names = collect($res->headers->getCookies())->map->getName();
    expect($names->contains(fn ($n) => str_starts_with($n, 'remember_web')))->toBeFalse();
});
