<?php

namespace App\Models;

use App\Enums\TourType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 行程／團
class Tour extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_code', 'supplier_id', 'destination', 'depart_date',
        'days', 'tour_type', 'airline', 'itinerary_url',
    ];

    protected function casts(): array
    {
        return [
            'depart_date' => 'date:Y-m-d',
            'tour_type' => TourType::class,
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // 回團日（回國日）＝出發日 + 天數
    public function returnDate(): ?\Illuminate\Support\Carbon
    {
        return $this->depart_date?->copy()->addDays((int) $this->days);
    }
}
