<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 建立訂單（彈窗新增）的驗證規則。
 *
 * 客人二擇一：既有 customer_id（exists）或 customer_name（無 id 時建立新客人）。
 * order_no 由後端 OrderNumberGenerator 產號，不接受前端傳入。
 * 三型 9 欄皆選填（未帶則沿用資料表預設 0），帶則須為 >= 0 的整數。
 */
class StoreOrderRequest extends FormRequest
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
            // 客人：既有 id 或新名字二擇一（至少一個）
            'customer_id' => ['nullable', 'integer', 'exists:customers,id', 'required_without:customer_name'],
            'customer_name' => ['nullable', 'string', 'max:255', 'required_without:customer_id'],

            // 基本欄（皆選填）
            'depart_date' => ['nullable', 'date'],
            'destination' => ['nullable', 'string', 'max:255'],
            'group_code' => ['nullable', 'string', 'max:255'],
            'agency_id' => ['nullable', 'integer', 'exists:agencies,id'],
            'agency_contact_id' => ['nullable', 'integer', 'exists:agency_contacts,id'],
            'workflow_status_id' => ['nullable', 'integer', 'exists:workflow_statuses,id'],
            'status' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],

            // 三型 9 欄：非負整數
            'adult_qty' => ['nullable', 'integer', 'min:0'],
            'no_bed_qty' => ['nullable', 'integer', 'min:0'],
            'infant_qty' => ['nullable', 'integer', 'min:0'],
            'adult_sell' => ['nullable', 'integer', 'min:0'],
            'no_bed_sell' => ['nullable', 'integer', 'min:0'],
            'infant_sell' => ['nullable', 'integer', 'min:0'],
            'adult_net' => ['nullable', 'integer', 'min:0'],
            'no_bed_net' => ['nullable', 'integer', 'min:0'],
            'infant_net' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
