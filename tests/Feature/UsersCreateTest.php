<?php

use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('users:create 建立 user 與關聯 staff', function () {
    $this->artisan('users:create', [
        'name' => '王小明',
        'email' => 'wang@example.com',
        '--password' => 'secret123',
    ])->assertSuccessful();

    $user = User::where('email', 'wang@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->name)->toBe('王小明');
    expect(Hash::check('secret123', $user->password))->toBeTrue();

    // 對應 staff 應建立且關聯正確
    $staff = Staff::where('user_id', $user->id)->first();
    expect($staff)->not->toBeNull();
    expect($staff->name)->toBe('王小明');
});

it('users:create 信箱重複時失敗且不新增', function () {
    User::factory()->create(['email' => 'dup@example.com']);
    $before = Staff::count();

    $this->artisan('users:create', [
        'name' => '重複',
        'email' => 'dup@example.com',
    ])->assertFailed();

    expect(Staff::count())->toBe($before);
});
