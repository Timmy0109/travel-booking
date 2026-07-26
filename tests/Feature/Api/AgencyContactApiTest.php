<?php

use App\Models\Agency;
use App\Models\AgencyContact;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('未登入呼叫窗口清單回 401', function () {
    // 不登入：直接打受保護路由
    $agency = Agency::factory()->create();

    $this->getJson("/api/v1/agencies/{$agency->id}/contacts")->assertUnauthorized();
});

it('於某旅行社建立窗口回 201 並落庫', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();

    $this->postJson("/api/v1/agencies/{$agency->id}/contacts", ['line_name' => '小美'])
        ->assertStatus(201)
        ->assertJsonPath('data.line_name', '小美');

    $this->assertDatabaseHas('agency_contacts', [
        'agency_id' => $agency->id,
        'line_name' => '小美',
    ]);
});

it('同社同名窗口回 422', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();
    AgencyContact::factory()->create(['agency_id' => $agency->id, 'line_name' => '小美']);

    $this->postJson("/api/v1/agencies/{$agency->id}/contacts", ['line_name' => '小美'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('line_name');

    expect(AgencyContact::where('agency_id', $agency->id)->where('line_name', '小美')->count())->toBe(1);
});

it('不同社可同名窗口回 201（證明複合唯一）', function () {
    $this->actingAs(User::factory()->create());
    $agencyA = Agency::factory()->create();
    $agencyB = Agency::factory()->create();
    AgencyContact::factory()->create(['agency_id' => $agencyA->id, 'line_name' => '小美']);

    // 另一家社用同一個 LINE 名 → 應可建立
    $this->postJson("/api/v1/agencies/{$agencyB->id}/contacts", ['line_name' => '小美'])
        ->assertStatus(201);

    $this->assertDatabaseHas('agency_contacts', [
        'agency_id' => $agencyB->id,
        'line_name' => '小美',
    ]);
});

it('窗口清單帶 q 回傳 exact 與 similar', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();
    AgencyContact::factory()->create(['agency_id' => $agency->id, 'line_name' => '大興小美']);
    AgencyContact::factory()->create(['agency_id' => $agency->id, 'line_name' => '阿明']);

    $res = $this->getJson("/api/v1/agencies/{$agency->id}/contacts?q=".urlencode('大興小'))
        ->assertOk();

    expect(collect($res->json('data.similar'))->pluck('line_name'))->toContain('大興小美');
    expect($res->json('data.items'))->toHaveCount(2);
});

it('可更新窗口', function () {
    $this->actingAs(User::factory()->create());
    $contact = AgencyContact::factory()->create(['line_name' => '小美']);

    $this->putJson("/api/v1/agency-contacts/{$contact->id}", ['line_name' => '大美'])
        ->assertOk()
        ->assertJsonPath('data.line_name', '大美');

    $this->assertDatabaseHas('agency_contacts', ['id' => $contact->id, 'line_name' => '大美']);
});

it('更新窗口為同社他人同名回 422', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();
    AgencyContact::factory()->create(['agency_id' => $agency->id, 'line_name' => '小美']);
    $contact = AgencyContact::factory()->create(['agency_id' => $agency->id, 'line_name' => '阿明']);

    $this->putJson("/api/v1/agency-contacts/{$contact->id}", ['line_name' => '小美'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('line_name');
});

it('可刪除窗口', function () {
    $this->actingAs(User::factory()->create());
    $contact = AgencyContact::factory()->create();

    $this->deleteJson("/api/v1/agency-contacts/{$contact->id}")
        ->assertOk()
        ->assertJson(['message' => '已刪除']);

    $this->assertDatabaseMissing('agency_contacts', ['id' => $contact->id]);
});

it('有訂單的窗口禁刪回 409 且仍在', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();
    $contact = AgencyContact::factory()->create(['agency_id' => $agency->id]);
    // 建一筆引用此窗口的訂單（factory 會自動建 customer）
    Order::factory()->create([
        'agency_id' => $agency->id,
        'agency_contact_id' => $contact->id,
    ]);

    $this->deleteJson("/api/v1/agency-contacts/{$contact->id}")
        ->assertStatus(409)
        ->assertJson(['message' => '此窗口已有訂單，不可刪除']);

    // 參照保護：窗口仍在
    $this->assertDatabaseHas('agency_contacts', ['id' => $contact->id]);
});

it('刪除旅行社時其窗口一併消失（cascade）', function () {
    $this->actingAs(User::factory()->create());
    $agency = Agency::factory()->create();
    $c1 = AgencyContact::factory()->create(['agency_id' => $agency->id, 'line_name' => '小美']);
    $c2 = AgencyContact::factory()->create(['agency_id' => $agency->id, 'line_name' => '阿明']);

    $this->deleteJson("/api/v1/agencies/{$agency->id}")->assertOk();

    $this->assertDatabaseMissing('agencies', ['id' => $agency->id]);
    $this->assertDatabaseMissing('agency_contacts', ['id' => $c1->id]);
    $this->assertDatabaseMissing('agency_contacts', ['id' => $c2->id]);
});
