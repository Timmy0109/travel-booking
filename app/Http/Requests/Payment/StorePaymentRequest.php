<?php

namespace App\Http\Requests\Payment;

use App\Enums\Counterparty;
use App\Enums\PaymentDirection;
use App\Enums\PaymentItem;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::enum(PaymentDirection::class)],
            'counterparty' => ['required', Rule::enum(Counterparty::class)],
            'item' => ['required', Rule::enum(PaymentItem::class)],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'integer', 'min:0'],
            'customer_paid_date' => ['nullable', 'date'],
            'bank_fee' => ['nullable', 'integer'],
            'channel' => ['nullable', 'string', 'max:100'],
            'issue_receipt' => ['nullable', 'boolean'],
        ];
    }
}
