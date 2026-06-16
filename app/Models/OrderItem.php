<?php

namespace App\Models;

use App\Enums\PaxType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 訂單明細（金額一律 INTEGER）
class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'batch_no', 'pax_type', 'qty', 'price_sell',
        'price_partner', 'price_net', 'extra_fee', 'extra_cost', 'note',
    ];

    protected function casts(): array
    {
        return [
            'pax_type' => PaxType::class,
            'qty' => 'integer',
            'price_sell' => 'integer',
            'price_partner' => 'integer',
            'price_net' => 'integer',
            'extra_fee' => 'integer',
            'extra_cost' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // 本明細售價小計（規則 1 的一部分）
    public function lineSell(): int
    {
        return (int) $this->price_sell * (int) $this->qty;
    }

    // 本明細應付旅行社 NET 小計（規則 2 的一部分）
    public function lineNet(): int
    {
        return (int) $this->price_net * (int) $this->qty;
    }

    // 本明細夥伴佣金毛額（規則 3）：price_partner 為 null 時視為無價差＝0
    public function lineCommission(): int
    {
        $partnerPrice = $this->price_partner ?? $this->price_sell;

        return ((int) $this->price_sell - (int) $partnerPrice) * (int) $this->qty;
    }
}
