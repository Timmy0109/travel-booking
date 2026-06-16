<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// 訂單旅客（房型）指派。護照一律遮罩，不輸出完整號碼或圖檔路徑（規則 9）
class OrderTravelerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'order_no' => $this->whenLoaded('order', fn () => $this->order->order_no),
            'item_id' => $this->item_id,
            // 人數類型由所屬明細決定
            'pax_type' => $this->whenLoaded('item', fn () => $this->item->pax_type?->value),
            'pax_type_label' => $this->whenLoaded('item', fn () => $this->item->pax_type?->label()),
            'room_no' => $this->room_no,
            'room_type' => $this->room_type?->value,
            'room_type_label' => $this->room_type?->label(),
            'meal_note' => $this->meal_note,
            // 旅客摘要：護照號碼一律遮罩，不洩漏完整值與圖檔路徑
            'traveler' => $this->whenLoaded('traveler', fn () => [
                'id' => $this->traveler->id,
                'name_cn' => $this->traveler->name_cn,
                'name_passport' => $this->traveler->name_passport,
                'passport_no' => $this->traveler->masked_passport_no,
                'passport_expiry' => $this->traveler->passport_expiry?->format('Y-m-d'),
                'diet_needs' => $this->traveler->diet_needs,
                'seat_pref' => $this->traveler->seat_pref,
                'has_passport_image' => $this->traveler->hasPassportImage(),
            ]),
        ];
    }
}
