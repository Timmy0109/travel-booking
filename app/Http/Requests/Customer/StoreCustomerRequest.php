<?php

namespace App\Http\Requests\Customer;

use App\Enums\AnchorType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:255'],
            'anchor_type' => ['nullable', Rule::enum(AnchorType::class)],
            'line_user_id' => ['nullable', 'string', 'max:255', 'unique:customers,line_user_id'],
            'phone' => ['nullable', 'string', 'max:50'],
            'real_name' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'array'],
        ];
    }
}
