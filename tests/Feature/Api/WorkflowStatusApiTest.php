<?php

use App\Models\Order;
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

it('可修改流程狀態名稱', function () {
    $this->actingAs(User::factory()->create());
    $w = WorkflowStatus::factory()->create(['name' => '舊名']);

    $this->putJson("/api/v1/workflow-statuses/{$w->id}", ['name' => '新名'])
        ->assertOk()
        ->assertJsonPath('data.name', '新名');

    $this->assertDatabaseHas('workflow_statuses', ['id' => $w->id, 'name' => '新名']);
});

it('修改為他人同名回 422', function () {
    $this->actingAs(User::factory()->create());
    WorkflowStatus::factory()->create(['name' => '甲']);
    $w = WorkflowStatus::factory()->create(['name' => '乙']);

    $this->putJson("/api/v1/workflow-statuses/{$w->id}", ['name' => '甲'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('修改自己同名不算衝突', function () {
    $this->actingAs(User::factory()->create());
    $w = WorkflowStatus::factory()->create(['name' => '不變']);

    $this->putJson("/api/v1/workflow-statuses/{$w->id}", ['name' => '不變'])
        ->assertOk();
});

it('未使用的流程狀態可刪除', function () {
    $this->actingAs(User::factory()->create());
    $w = WorkflowStatus::factory()->create(['name' => '未用']);

    $this->deleteJson("/api/v1/workflow-statuses/{$w->id}")
        ->assertOk()
        ->assertJson(['message' => '已刪除']);

    $this->assertDatabaseMissing('workflow_statuses', ['id' => $w->id]);
});

it('使用中的流程狀態禁刪回 409 且仍在', function () {
    $this->actingAs(User::factory()->create());
    $w = WorkflowStatus::factory()->create(['name' => '使用中']);
    Order::factory()->create(['workflow_status_id' => $w->id]);

    $this->deleteJson("/api/v1/workflow-statuses/{$w->id}")
        ->assertStatus(409)
        ->assertJson(['message' => '此作業流程已被訂單使用，不可刪除']);

    $this->assertDatabaseHas('workflow_statuses', ['id' => $w->id]);
});
