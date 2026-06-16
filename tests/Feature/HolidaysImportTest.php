<?php

use App\Models\Holiday;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('holidays:import 可從 CSV 匯入年度假日', function () {
    $this->artisan('holidays:import', ['file' => database_path('data/holidays-2026.csv')])
        ->assertSuccessful();

    expect(Holiday::whereDate('date', '2026-01-01')->exists())->toBeTrue();
    expect(Holiday::count())->toBe(6);
});
