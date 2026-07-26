<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 訂單主體（去正規化：三型人數／客報／NET 各自落庫）。
 *
 * 計算欄位（已付訂金/尾款、未收尾款、利潤等）不落庫，由後端 OrderCalculator 即時計算。
 */
class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory;

    /**
     * 可批量賦值欄位。
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_no',
        'depart_date',
        'destination',
        'group_code',
        'agency_id',
        'agency_contact_id',
        'customer_id',
        'workflow_status_id',
        'adult_qty',
        'no_bed_qty',
        'infant_qty',
        'adult_sell',
        'no_bed_sell',
        'infant_sell',
        'adult_net',
        'no_bed_net',
        'infant_net',
        'status',
        'cancelled',
        'notes',
    ];

    /**
     * 屬性轉型。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'cancelled' => 'boolean',
        'depart_date' => 'date',
        'adult_qty' => 'integer',
        'no_bed_qty' => 'integer',
        'infant_qty' => 'integer',
        'adult_sell' => 'integer',
        'no_bed_sell' => 'integer',
        'infant_sell' => 'integer',
        'adult_net' => 'integer',
        'no_bed_net' => 'integer',
        'infant_net' => 'integer',
    ];

    /**
     * 額外費用/成本明細。
     *
     * @return HasMany<OrderExtra, $this>
     */
    public function extras(): HasMany
    {
        return $this->hasMany(OrderExtra::class);
    }

    /**
     * 下單的旅行社。
     *
     * @return BelongsTo<Agency, $this>
     */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /**
     * 該旅行社的訂單業務窗口。
     *
     * @return BelongsTo<AgencyContact, $this>
     */
    public function agencyContact(): BelongsTo
    {
        return $this->belongsTo(AgencyContact::class);
    }

    /**
     * 客人。
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * 作業流程狀態。
     *
     * @return BelongsTo<WorkflowStatus, $this>
     */
    public function workflowStatus(): BelongsTo
    {
        return $this->belongsTo(WorkflowStatus::class);
    }
}
