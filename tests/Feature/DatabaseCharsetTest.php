<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// dev-environment spec 場景：utf8mb4 — 任一文字欄位寫入含 emoji 的字串，儲存與讀取皆不失真
it('utf8mb4：emoji 寫入讀出不失真', function () {
    $name = '小美😀🎉台北101';

    $user = User::create([
        'name' => $name,
        'email' => 'emoji@example.com',
        'password' => bcrypt('password'),
    ]);

    $fresh = User::find($user->id);
    expect($fresh->name)->toBe($name);
});
