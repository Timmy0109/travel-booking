<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'direction' => $this->direction?->value,
            'direction_label' => $this->direction?->label(),
            'counterparty' => $this->counterparty?->value,
            'counterparty_label' => $this->counterparty?->label(),
            'item' => $this->item?->value,
            'item_label' => $this->item?->label(),
            'method' => $this->method?->value,
            'method_label' => $this->method?->label(),
            'channel' => $this->channel,
            'amount' => $this->amount,
            'customer_paid_date' => $this->customer_paid_date?->format('Y-m-d'),
            'expected_settle_date' => $this->expected_settle_date?->format('Y-m-d'),
            'settled_date' => $this->settled_date?->format('Y-m-d'),
            'bank_fee' => $this->bank_fee,
            'receipt_no' => $this->receipt_no,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            // 跨訂單列表用：所屬訂單編號與客戶稱呼（需 with('order.customer')）
            'order' => $this->whenLoaded('order', fn () => [
                'id' => $this->order->id,
                'order_no' => $this->order->order_no,
                'customer_display_name' => $this->order->customer?->display_name,
            ]),
            // D3 樂觀並發：前端編輯時回送此值比對
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
