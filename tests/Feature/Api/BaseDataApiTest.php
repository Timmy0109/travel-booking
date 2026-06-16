<?php

use App\Models\Partner;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

// suppliers
it('可建立承辦旅行社', function () {
    $this->postJson('/api/v1/suppliers', [
        'name' => '雄獅旅遊',
        'contact_name' => '陳專員',
        'contact_phone' => '0223456789',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', '雄獅旅遊');

    $this->assertDatabaseHas('suppliers', ['name' => '雄獅旅遊']);
});

it('可更新承辦旅行社', function () {
    $supplier = Supplier::factory()->create(['name' => '可樂旅遊']);

    $this->patchJson("/api/v1/suppliers/{$supplier->id}", ['name' => '可樂旅遊（更新）'])
        ->assertOk()
        ->assertJsonPath('data.name', '可樂旅遊（更新）');

    $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'name' => '可樂旅遊（更新）']);
});

// partners
it('可建立合作夥伴', function () {
    $this->postJson('/api/v1/partners', [
        'name' => '阿明工作室',
        'bank_account' => '700-1234567',
        'note' => '分潤對象',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', '阿明工作室');

    $this->assertDatabaseHas('partners', ['name' => '阿明工作室']);
});

it('可更新合作夥伴', function () {
    $partner = Partner::factory()->create();

    $this->patchJson("/api/v1/partners/{$partner->id}", ['note' => '已停止合作'])
        ->assertOk()
        ->assertJsonPath('data.note', '已停止合作');
});

// staff
it('可建立承辦業務', function () {
    $this->postJson('/api/v1/staff', [
        'name' => '王業務',
        'phone' => '0912000111',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', '王業務');

    $this->assertDatabaseHas('staff', ['name' => '王業務']);
});

it('可更新承辦業務', function () {
    $staff = Staff::factory()->create();

    $this->patchJson("/api/v1/staff/{$staff->id}", ['phone' => '0900111222'])
        ->assertOk()
        ->assertJsonPath('data.phone', '0900111222');
});
