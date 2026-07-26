<?php

use App\Models\User;
use App\Models\WorkflowStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('未登入呼叫流程狀態清單回 401', function () {
    $this->getJson('/api/v1/workflow-statuses')->assertUnauthorized();
});

it('清單依 sort 小到大排序', function () {
    $this->actingAs(User::factory()->create());
    WorkflowStatus::factory()->create(['name' => 'B', 'sort' => 2]);
    WorkflowStatus::factory()->create(['name' => 'A', 'sort' => 1]);

    $res = $this->getJson('/api/v1/workflow-statuses')->assertOk();
    expect(collect($res->json('data'))->pluck('name')->all())->toBe(['A', 'B']);
});

it('自增流程狀態時 sort 預設接在最後', function () {
    $this->actingAs(User::factory()->create());
    WorkflowStatus::factory()->create(['name' => '既有', 'sort' => 5]);

    $this->postJson('/api/v1/workflow-statuses', ['name' => '新狀態'])
        ->assertStatus(201)
        ->assertJsonPath('data.sort', 6);

    $this->assertDatabaseHas('workflow_statuses', ['name' => '新狀態', 'sort' => 6]);
});

it('自增流程狀態同名回 422', function () {
    $this->actingAs(User::factory()->create());
    WorkflowStatus::factory()->create(['name' => '重複']);

    $this->postJson('/api/v1/workflow-statuses', ['name' => '重複'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');
});
