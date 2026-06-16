<?php

namespace App\Http\Requests\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // 收款更新採部分更新（sometimes）：標記結算、修正金額或付款方式等
        return [
            'settled_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::enum(PaymentStatus::class)],
            'method' => ['sometimes', Rule::enum(PaymentMethod::class)],
            'amount' => ['sometimes', 'integer'],
            'bank_fee' => ['nullable', 'integer'],
            'customer_paid_date' => ['nullable', 'date'],
            'expected_settle_date' => ['nullable', 'date'],
        ];
    }
}
