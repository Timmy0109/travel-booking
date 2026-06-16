<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // 全用 sometimes，支援部分欄位 PATCH 更新
    public function rules(): array
    {
        return [
            'contract_signed' => ['sometimes', 'boolean'],
            'receipt_issued' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'partner_id' => ['sometimes', 'nullable', 'exists:partners,id'],
            'staff_id' => ['sometimes', 'exists:staff,id'],
            'status' => ['sometimes', Rule::enum(OrderStatus::class)],
        ];
    }
}
