<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// 旅客列表：護照號碼一律回遮罩（完整值需授權角色，屬後續里程碑）
class TravelerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'name_cn' => $this->name_cn,
            'name_passport' => $this->name_passport,
            'birthday' => $this->birthday?->format('Y-m-d'),
            'passport_no' => $this->masked_passport_no,
            'passport_expiry' => $this->passport_expiry?->format('Y-m-d'),
            'diet_needs' => $this->diet_needs,
            'room_pref' => $this->room_pref,
            'seat_pref' => $this->seat_pref,
            'ocr_status' => $this->ocr_status?->value,
            'ocr_status_label' => $this->ocr_status?->label(),
            'data_source' => $this->data_source?->value,
            'has_passport_image' => $this->hasPassportImage(),
            // 已載入 customer 時附帶客戶基本資訊（建立訂單／列表顯示用）
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'display_name' => $this->customer->display_name,
            ]),
        ];
    }
}
