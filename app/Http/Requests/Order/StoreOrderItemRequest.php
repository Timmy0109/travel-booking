<?php

namespace App\Http\Requests\Order;

use App\Enums\PaxType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // 欄位規則對齊 StoreOrderRequest 的 items.*（金額一律 INTEGER）
    public function rules(): array
    {
        return [
            'batch_no' => ['nullable', 'string', 'max:50'],
            'pax_type' => ['required', Rule::enum(PaxType::class)],
            'qty' => ['required', 'integer', 'min:1'],
            'price_sell' => ['required', 'integer'],
            'price_partner' => ['nullable', 'integer'],
            'price_net' => ['required', 'integer'],
            'extra_fee' => ['nullable', 'integer'],
            'extra_cost' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
