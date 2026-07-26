<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 訂單額外費用/成本明細（kind＝fee 代收代付／cost 自吸成本）。
 */
class OrderExtra extends Model
{
    /** @use HasFactory<\Database\Factories\OrderExtraFactory> */
    use HasFactory;

    /**
     * 可批量賦值欄位。
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'kind',
        'name',
        'amount',
    ];

    /**
     * 屬性轉型。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'integer',
    ];

    /**
     * 所屬訂單。
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
