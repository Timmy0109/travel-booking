<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('users:create 建立可登入帳號', function () {
    $this->artisan('users:create', [
        'name' => '王小明',
        'email' => 'wang@example.com',
        '--password' => 'secret123',
    ])->assertSuccessful();

    $user = User::where('email', 'wang@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->name)->toBe('王小明');
    expect(Hash::check('secret123', $user->password))->toBeTrue();
});

it('users:create 信箱重複時失敗且不新增', function () {
    User::factory()->create(['email' => 'dup@example.com']);
    $before = User::count();

    $this->artisan('users:create', [
        'name' => '重複',
        'email' => 'dup@example.com',
    ])->assertFailed();

    expect(User::count())->toBe($before);
});
