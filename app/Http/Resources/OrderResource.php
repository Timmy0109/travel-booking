<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_no' => $this->order_no,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'contract_signed' => $this->contract_signed,
            'receipt_issued' => $this->receipt_issued,
            'is_direct' => $this->isDirect(),
            'notes' => $this->notes,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'tour' => new TourResource($this->whenLoaded('tour')),
            'staff' => new StaffResource($this->whenLoaded('staff')),
            'partner' => $this->whenLoaded('partner', fn () => $this->partner ? new PartnerResource($this->partner) : null),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            // 金額一律由後端 Service 計算（規則 1~5、8）
            'amounts' => [
                'receivable' => $this->receivable(),
                'payable_supplier' => $this->payableSupplier(),
                'partner_commission' => $this->partnerCommission(),
                'profit' => $this->profit(),
                'outstanding_receivable' => $this->outstandingReceivable(),
                'outstanding_payable_supplier' => $this->outstandingPayableSupplier(),
            ],
            'created_at' => $this->created_at,
            // D3 樂觀並發：前端編輯時回送此值比對
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
