<?php

use App\Models\Customer;
use App\Models\CustomerAlias;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('可建立客戶', function () {
    $this->postJson('/api/v1/customers', ['display_name' => '王小明', 'phone' => '0912345678'])
        ->assertCreated()
        ->assertJsonPath('data.display_name', '王小明');

    $this->assertDatabaseHas('customers', ['display_name' => '王小明']);
});

it('搜尋可比對別名', function () {
    $c = Customer::factory()->create(['display_name' => '陳大文']);
    CustomerAlias::factory()->for($c)->create(['alias_name' => '阿文', 'alias_type' => 'line_nick']);

    $this->getJson('/api/v1/customers?search=阿文')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.display_name', '陳大文');
});
