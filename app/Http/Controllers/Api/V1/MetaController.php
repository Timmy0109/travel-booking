<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AliasType;
use App\Enums\AnchorType;
use App\Enums\Counterparty;
use App\Enums\DataSource;
use App\Enums\OcrStatus;
use App\Enums\OrderStatus;
use App\Enums\PaxType;
use App\Enums\PaymentDirection;
use App\Enums\PaymentItem;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RoomType;
use App\Enums\TourType;
use App\Http\Controllers\Controller;

// 列舉 meta：供前端下拉／標籤使用，回各 enum 的 value 與繁中 label
class MetaController extends Controller
{
    // 回傳所有列舉的 [{value,label}]；鍵名採 snake_case
    public function enums()
    {
        return response()->json([
            'order_status' => $this->options(OrderStatus::cases()),
            'pax_type' => $this->options(PaxType::cases()),
            'room_type' => $this->options(RoomType::cases()),
            'payment_direction' => $this->options(PaymentDirection::cases()),
            'counterparty' => $this->options(Counterparty::cases()),
            'payment_item' => $this->options(PaymentItem::cases()),
            'payment_method' => $this->options(PaymentMethod::cases()),
            'payment_status' => $this->options(PaymentStatus::cases()),
            'anchor_type' => $this->options(AnchorType::cases()),
            'alias_type' => $this->options(AliasType::cases()),
            'ocr_status' => $this->options(OcrStatus::cases()),
            'data_source' => $this->options(DataSource::cases()),
            'tour_type' => $this->options(TourType::cases()),
        ]);
    }

    // 將 enum cases 轉為 [{value,label}]
    private function options(array $cases): array
    {
        return array_map(
            fn ($case) => ['value' => $case->value, 'label' => $case->label()],
            $cases
        );
    }
}
