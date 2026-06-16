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
    $this->getJson('/api/v1/customers')->assertUnauthorized();
});

it('已登入可取得自身資訊', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});
