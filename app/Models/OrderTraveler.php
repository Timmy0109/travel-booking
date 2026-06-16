<?php

namespace App\Models;

use App\Enums\RoomType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 訂單與旅客、明細的對應
class OrderTraveler extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'traveler_id', 'item_id', 'room_no', 'room_type', 'meal_note',
    ];

    protected function casts(): array
    {
        return [
            'room_type' => RoomType::class,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function traveler(): BelongsTo
    {
        return $this->belongsTo(Traveler::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'item_id');
    }
}
