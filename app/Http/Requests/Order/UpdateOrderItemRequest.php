<?php

namespace App\Http\Requests\Order;

use App\Enums\PaxType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // 全用 sometimes，支援部分欄位 PATCH 更新（金額一律 INTEGER）
    public function rules(): array
    {
        return [
            'batch_no' => ['sometimes', 'nullable', 'string', 'max:50'],
            'pax_type' => ['sometimes', Rule::enum(PaxType::class)],
            'qty' => ['sometimes', 'integer', 'min:1'],
            'price_sell' => ['sometimes', 'integer'],
            'price_partner' => ['sometimes', 'nullable', 'integer'],
            'price_net' => ['sometimes', 'integer'],
            'extra_fee' => ['sometimes', 'nullable', 'integer'],
            'extra_cost' => ['sometimes', 'nullable', 'integer'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
