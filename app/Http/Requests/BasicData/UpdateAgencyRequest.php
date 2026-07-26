<?php

namespace App\Http\Requests\BasicData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 更新旅行社的驗證規則。
 */
class UpdateAgencyRequest extends FormRequest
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
            // 更新時 name 可不帶；若帶則必填、唯一（排除自己）
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('agencies', 'name')->ignore($this->route('agency')),
            ],
            'note' => ['nullable', 'string'],
        ];
    }
}
