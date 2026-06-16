<?php

namespace App\Http\Requests\Customer;

use App\Enums\AnchorType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customerId = $this->route('customer')->id ?? null;

        return [
            'display_name' => ['sometimes', 'required', 'string', 'max:255'],
            'anchor_type' => ['nullable', Rule::enum(AnchorType::class)],
            'line_user_id' => ['nullable', 'string', 'max:255', Rule::unique('customers', 'line_user_id')->ignore($customerId)],
            'phone' => ['nullable', 'string', 'max:50'],
            'real_name' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'array'],
        ];
    }
}
