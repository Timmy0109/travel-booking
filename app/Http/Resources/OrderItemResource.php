<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'batch_no' => $this->batch_no,
            'pax_type' => $this->pax_type?->value,
            'pax_type_label' => $this->pax_type?->label(),
            'qty' => $this->qty,
            'price_sell' => $this->price_sell,
            'price_partner' => $this->price_partner,
            'price_net' => $this->price_net,
            'extra_fee' => $this->extra_fee,
            'extra_cost' => $this->extra_cost,
            'note' => $this->note,
            'line_sell' => $this->lineSell(),
            'line_net' => $this->lineNet(),
            // D3 樂觀並發：前端編輯時回送此值比對
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
