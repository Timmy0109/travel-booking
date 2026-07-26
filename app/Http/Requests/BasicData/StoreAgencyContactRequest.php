<?php

namespace App\Http\Requests\BasicData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 於某旅行社底下建立訂單業務窗口的驗證規則。
 */
class StoreAgencyContactRequest extends FormRequest
{
    // 單人內部系統，登入即授權
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // LINE 名必填；同一旅行社底下不可重複（複合唯一：agency_id + line_name）
            'line_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('agency_contacts', 'line_name')
                    ->where('agency_id', $this->route('agency')->id),
            ],
            'note' => ['nullable', 'string'],
        ];
    }
}
