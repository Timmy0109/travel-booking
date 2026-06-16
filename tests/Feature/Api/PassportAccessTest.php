<?php

use App\Models\Traveler;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('明細的護照號碼一律遮罩，不洩漏完整值與圖檔路徑', function () {
    $t = Traveler::factory()->create(['passport_no' => '310000009']);

    $this->getJson("/api/v1/travelers/{$t->id}")
        ->assertOk()
        ->assertJsonPath('data.passport_no', '31******9')
        ->assertJsonMissingPath('data.passport_img_path');
});

it('上傳護照圖檔：加密儲存、設定路徑、寫 upload log', function () {
    $t = Traveler::factory()->create();

    $this->postJson("/api/v1/travelers/{$t->id}/passport-image", [
        'image' => UploadedFile::fake()->create('passport.jpg', 200, 'image/jpeg'),
    ])->assertCreated()->assertJsonPath('has_passport_image', true);

    $t->refresh();
    expect($t->passport_img_path)->not->toBeNull();
    Storage::disk('local')->assertExists($t->passport_img_path);
    $this->assertDatabaseHas('passport_access_logs', [
        'traveler_id' => $t->id, 'user_id' => $this->user->id, 'action' => 'upload',
    ]);
});

it('讀完整護照號碼會寫 view_number log', function () {
    $t = Traveler::factory()->create(['passport_no' => '310000009']);

    $this->getJson("/api/v1/travelers/{$t->id}/passport-number")
        ->assertOk()
        ->assertJsonPath('passport_no', '310000009');

    $this->assertDatabaseHas('passport_access_logs', [
        'traveler_id' => $t->id, 'action' => 'view_number', 'user_id' => $this->user->id,
    ]);
});

it('讀護照圖檔會寫 view_image log 並回正確 mime', function () {
    $t = Traveler::factory()->create();
    $this->postJson("/api/v1/travelers/{$t->id}/passport-image", [
        'image' => UploadedFile::fake()->create('p.png', 100, 'image/png'),
    ])->assertCreated();

    $res = $this->get("/api/v1/travelers/{$t->id}/passport-image");
    $res->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('image/png');

    $this->assertDatabaseHas('passport_access_logs', [
        'traveler_id' => $t->id, 'action' => 'view_image',
    ]);
});
