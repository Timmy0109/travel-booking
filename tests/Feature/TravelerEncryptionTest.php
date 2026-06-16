<?php

use App\Models\Traveler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

// 規則 9：passport_no 以 encrypted cast 加密儲存
it('規則9：護照號碼加密儲存且可解密', function () {
    $t = Traveler::factory()->create(['passport_no' => '310000009']);

    $raw = DB::table('travelers')->where('id', $t->id)->value('passport_no');
    expect($raw)->not->toBe('310000009'); // 資料庫內為密文

    expect($t->fresh()->passport_no)->toBe('310000009'); // 模型讀取自動解密
});

// 規則 9：列表 API 回傳遮罩（31******9）
it('規則9：遮罩護照號碼為 31******9', function () {
    $t = Traveler::factory()->create(['passport_no' => '310000009']);

    expect($t->masked_passport_no)->toBe('31******9');
});
