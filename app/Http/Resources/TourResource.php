<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// 行程下拉資源
class TourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_code' => $this->group_code,
            'destination' => $this->destination,
            // Resource 手動回傳 Carbon 預設會變 ISO，需明確 format 成 Y-m-d
            'depart_date' => $this->depart_date?->format('Y-m-d'),
            'days' => $this->days,
            'tour_type' => $this->tour_type?->value,
            'tour_type_label' => $this->tour_type?->label(),
            'airline' => $this->airline,
            'itinerary_url' => $this->itinerary_url,
            'supplier' => $this->whenLoaded('supplier', fn () => [
                'id' => $this->supplier->id,
                'name' => $this->supplier->name,
            ]),
        ];
    }
}
