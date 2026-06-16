<?php

namespace App\Http\Requests\Tour;

use App\Enums\TourType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 更新行程／團的驗證
class UpdateTourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // 團號可空；非空時不可與其他團重複（排除自己）
            'group_code' => [
                'nullable', 'string', 'max:50',
                Rule::unique('tours', 'group_code')->ignore($this->route('tour')),
            ],
            'supplier_id' => ['sometimes', 'required', 'exists:suppliers,id'],
            'destination' => ['sometimes', 'required', 'string', 'max:255'],
            'depart_date' => ['sometimes', 'required', 'date'],
            'days' => ['sometimes', 'required', 'integer', 'min:1'],
            'tour_type' => ['sometimes', 'required', Rule::enum(TourType::class)],
            'airline' => ['nullable', 'string', 'max:50'],
            'itinerary_url' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
