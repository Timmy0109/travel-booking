<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use App\Enums\PaxType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'tour_id' => ['required', 'exists:tours,id'],
            'staff_id' => ['required', 'exists:staff,id'],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.batch_no' => ['nullable', 'string', 'max:50'],
            'items.*.pax_type' => ['required', Rule::enum(PaxType::class)],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price_sell' => ['required', 'integer'],
            'items.*.price_partner' => ['nullable', 'integer'],
            'items.*.price_net' => ['required', 'integer'],
            'items.*.extra_fee' => ['nullable', 'integer'],
            'items.*.extra_cost' => ['nullable', 'integer'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
