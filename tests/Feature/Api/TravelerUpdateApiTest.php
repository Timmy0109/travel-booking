<?php

use App\Models\Customer;
use App\Models\Traveler;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('PATCH 旅客可更新非護照欄位，且護照號碼仍為遮罩', function () {
    $traveler = Traveler::factory()->create([
        'name_cn' => '王小明',
        'passport_no' => '310000009',
        'diet_needs' => null,
    ]);

    $this->patchJson("/api/v1/travelers/{$traveler->id}", [
        'name_cn' => '王大明',
        'diet_needs' => '素食',
        'ocr_status' => 'verified',
    ])
        ->assertOk()
        ->assertJsonPath('data.name_cn', '王大明')
        ->assertJsonPath('data.diet_needs', '素食')
        ->assertJsonPath('data.ocr_status', 'verified')
        // 護照號碼一律遮罩，更新非護照欄位不應洩漏完整值
        ->assertJsonPath('data.passport_no', '31******9')
        ->assertJsonMissingPath('data.passport_img_path');

    $this->assertDatabaseHas('travelers', [
        'id' => $traveler->id, 'name_cn' => '王大明', 'diet_needs' => '素食',
    ]);
});

it('GET 旅客一頁式列表，護照號碼一律遮罩', function () {
    Traveler::factory()->create(['name_cn' => '陳一', 'passport_no' => '310000009']);
    Traveler::factory()->create(['name_cn' => '陳二']);

    $this->getJson('/api/v1/travelers')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.passport_no', fn ($v) => $v === null || ! str_contains((string) $v, '0000'));
});

it('GET 旅客列表可用 search 比對旅客姓名', function () {
    Traveler::factory()->create(['name_cn' => '張三', 'name_passport' => 'ZHANG SAN']);
    Traveler::factory()->create(['name_cn' => '李四']);

    $this->getJson('/api/v1/travelers?search=張三')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name_cn', '張三');
});

it('GET 旅客列表可用 search 比對客戶 display_name', function () {
    $customer = Customer::factory()->create(['display_name' => '美麗旅遊團']);
    Traveler::factory()->for($customer)->create(['name_cn' => '甲']);
    Traveler::factory()->create(['name_cn' => '乙']);

    $this->getJson('/api/v1/travelers?search=美麗旅遊團')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name_cn', '甲');
});

it('PATCH 護照號碼會變更 DB、回應遮罩並寫 edit_number 稽核 log', function () {
    $traveler = Traveler::factory()->create(['passport_no' => '310000009']);

    $this->patchJson("/api/v1/travelers/{$traveler->id}/passport-number", [
        'passport_no' => '987654321',
    ])
        ->assertOk()
        // 回應仍為遮罩，不洩漏新的完整號碼
        ->assertJsonPath('data.passport_no', '98******1');

    // DB 中完整號碼已更新（encrypted cast 取出後比對）
    $traveler->refresh();
    expect($traveler->passport_no)->toBe('987654321');

    // 寫入 edit_number 稽核紀錄（誰／哪位旅客／動作）
    $this->assertDatabaseHas('passport_access_logs', [
        'traveler_id' => $traveler->id,
        'user_id' => $this->user->id,
        'action' => 'edit_number',
    ]);
});
