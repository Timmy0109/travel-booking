<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 更新訂單（PATCH，格內單欄更新）的驗證規則。
 *
 * 全欄 sometimes：只驗證有帶到的欄位子集；order_no 不可改。
 * customer_id 若帶則必填且須 exists（訂單一定要有客人，不可清空）。
 */
class UpdateOrderRequest extends FormRequest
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
            'depart_date' => ['sometimes', 'nullable', 'date'],
            'destination' => ['sometimes', 'nullable', 'string', 'max:255'],
            'group_code' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'string', 'max:255'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'agency_id' => ['sometimes', 'nullable', 'integer', 'exists:agencies,id'],
            'agency_contact_id' => ['sometimes', 'nullable', 'integer', 'exists:agency_contacts,id'],
            'customer_id' => ['sometimes', 'required', 'integer', 'exists:customers,id'],
            'workflow_status_id' => ['sometimes', 'nullable', 'integer', 'exists:workflow_statuses,id'],

            // 三型 9 欄：非負整數
            'adult_qty' => ['sometimes', 'integer', 'min:0'],
            'no_bed_qty' => ['sometimes', 'integer', 'min:0'],
            'infant_qty' => ['sometimes', 'integer', 'min:0'],
            'adult_sell' => ['sometimes', 'integer', 'min:0'],
            'no_bed_sell' => ['sometimes', 'integer', 'min:0'],
            'infant_sell' => ['sometimes', 'integer', 'min:0'],
            'adult_net' => ['sometimes', 'integer', 'min:0'],
            'no_bed_net' => ['sometimes', 'integer', 'min:0'],
            'infant_net' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
