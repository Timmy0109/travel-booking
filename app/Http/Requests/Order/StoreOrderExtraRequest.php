<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 建立／更新訂單額外費用明細的驗證規則。
 *
 * kind：fee（代收代付，兩邊同增、pass-through）或 cost（自吸成本，只扣利潤）。
 * amount：非負整數（新台幣整數）；退費屬 payments（區塊3），不在此以負數表示。
 * PUT 更新沿用本規則（全欄替換）。
 */
class StoreOrderExtraRequest extends FormRequest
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
            'kind' => ['required', 'in:fee,cost'],
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:0'],
        ];
    }
}
