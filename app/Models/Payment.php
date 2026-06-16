<?php

namespace App\Models;

use App\Enums\Counterparty;
use App\Enums\PaymentDirection;
use App\Enums\PaymentItem;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 三段金流紀錄
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'direction', 'counterparty', 'item', 'method', 'channel',
        'amount', 'customer_paid_date', 'expected_settle_date', 'settled_date',
        'bank_fee', 'receipt_no', 'status',
    ];

    protected function casts(): array
    {
        return [
            'direction' => PaymentDirection::class,
            'counterparty' => Counterparty::class,
            'item' => PaymentItem::class,
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'bank_fee' => 'integer',
            'customer_paid_date' => 'date:Y-m-d',
            'expected_settle_date' => 'date:Y-m-d',
            'settled_date' => 'date:Y-m-d',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
