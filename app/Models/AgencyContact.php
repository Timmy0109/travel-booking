<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 旅行社的訂單業務窗口（＝LINE 名）。
 */
class AgencyContact extends Model
{
    /** @use HasFactory<\Database\Factories\AgencyContactFactory> */
    use HasFactory;

    /**
     * 可批量賦值欄位。
     *
     * @var list<string>
     */
    protected $fillable = [
        'agency_id',
        'line_name',
        'note',
    ];

    /**
     * 所屬旅行社。
     *
     * @return BelongsTo<Agency, $this>
     */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /**
     * 以此窗口為訂單業務的所有訂單（供刪除前的參照保護判斷）。
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
