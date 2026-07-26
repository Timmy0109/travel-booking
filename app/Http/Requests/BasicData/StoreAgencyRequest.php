<?php

namespace App\Http\Requests\BasicData;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 建立旅行社的驗證規則。
 */
class StoreAgencyRequest extends FormRequest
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
            // 旅行社名稱必填、不可與既有完全同名（完全重複 → 422）
            'name' => ['required', 'string', 'max:255', 'unique:agencies,name'],
            'note' => ['nullable', 'string'],
        ];
    }
}
