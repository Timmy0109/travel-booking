<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Services\OrderCalculator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 訂單主檔。金額計算一律委派 OrderCalculator（前端只顯示、不計算）
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_no', 'customer_id', 'tour_id', 'staff_id', 'partner_id',
        'status', 'contract_signed', 'receipt_issued', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'contract_signed' => 'boolean',
            'receipt_issued' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function orderTravelers(): HasMany
    {
        return $this->hasMany(OrderTraveler::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // partner_id 為 null＝直客
    public function isDirect(): bool
    {
        return is_null($this->partner_id);
    }

    public function isCancelled(): bool
    {
        return $this->status === OrderStatus::Cancelled;
    }

    /* ---- 金額（委派 Service，規則 1~5、8） ---- */

    public function receivable(): int
    {
        return app(OrderCalculator::class)->receivable($this);
    }

    public function payableSupplier(): int
    {
        return app(OrderCalculator::class)->payableSupplier($this);
    }

    public function partnerCommission(): int
    {
        return app(OrderCalculator::class)->partnerCommission($this);
    }

    public function profit(): int
    {
        return app(OrderCalculator::class)->profit($this);
    }

    public function outstandingReceivable(): int
    {
        return app(OrderCalculator::class)->outstandingReceivable($this);
    }

    public function outstandingPayableSupplier(): int
    {
        return app(OrderCalculator::class)->outstandingPayableSupplier($this);
    }
}
