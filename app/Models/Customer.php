<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 客人（可事後合併重複客人）。
 */
class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory;

    /**
     * 可批量賦值欄位。
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'merged_into_id',
        'note',
    ];

    /**
     * 被歸戶到的主客人（自參照）。
     *
     * @return BelongsTo<Customer, $this>
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'merged_into_id');
    }

    /**
     * 該客人的所有訂單。
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
