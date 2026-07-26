<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 下單的旅行社。
 */
class Agency extends Model
{
    /** @use HasFactory<\Database\Factories\AgencyFactory> */
    use HasFactory;

    /**
     * 可批量賦值欄位。
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'note',
    ];

    /**
     * 該旅行社的所有訂單業務窗口。
     *
     * @return HasMany<AgencyContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(AgencyContact::class);
    }

    /**
     * 以此旅行社下單的所有訂單（供刪除前的參照保護判斷）。
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
