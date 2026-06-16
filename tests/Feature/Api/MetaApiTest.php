<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('meta/enums 回傳各列舉的 value 與 label', function () {
    $res = $this->getJson('/api/v1/meta/enums')
        ->assertOk()
        ->assertJsonStructure([
            'order_status' => [['value', 'label']],
            'pax_type' => [['value', 'label']],
            'room_type',
            'payment_direction',
            'counterparty',
            'payment_item',
            'payment_method',
            'payment_status',
            'anchor_type',
            'alias_type',
            'ocr_status',
            'data_source',
            'tour_type',
        ]);

    // 抽查內容：訂單狀態應含 inquiry 與其繁中 label
    $res->assertJsonPath('order_status.0.value', 'inquiry')
        ->assertJsonPath('order_status.0.label', '詢問中');
});
