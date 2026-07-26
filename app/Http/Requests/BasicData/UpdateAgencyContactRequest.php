<?php

namespace App\Http\Requests\BasicData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 更新訂單業務窗口的驗證規則。
 */
class UpdateAgencyContactRequest extends FormRequest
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
            // 更新時 line_name 可不帶；若帶則必填、於同社內唯一（排除自己）
            'line_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('agency_contacts', 'line_name')
                    ->where('agency_id', $this->route('agencyContact')->agency_id)
                    ->ignore($this->route('agencyContact')),
            ],
            'note' => ['nullable', 'string'],
        ];
    }
}
