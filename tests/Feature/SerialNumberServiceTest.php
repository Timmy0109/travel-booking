<?php

use App\Models\Order;
use App\Models\Payment;
use App\Services\SerialNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('order_no 格式 TTR{yy}-0001 並逐筆遞增', function () {
    $svc = app(SerialNumberService::class);
    $date = Carbon::parse('2026-06-13');

    expect($svc->nextOrderNo($date))->toBe('TTR26-0001');

    Order::factory()->create(['order_no' => 'TTR26-0001']);
    expect($svc->nextOrderNo($date))->toBe('TTR26-0002');
});

it('receipt_no 格式 R{yy}-0001 並逐筆遞增', function () {
    $svc = app(SerialNumberService::class);
    $date = Carbon::parse('2026-06-13');

    expect($svc->nextReceiptNo($date))->toBe('R26-0001');

    Payment::factory()->create(['receipt_no' => 'R26-0001']);
    expect($svc->nextReceiptNo($date))->toBe('R26-0002');
});
