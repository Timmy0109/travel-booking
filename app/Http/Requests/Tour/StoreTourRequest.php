<?php

namespace App\Http\Requests\Tour;

use App\Enums\TourType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 建立行程／團的驗證
class StoreTourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // 團號可空；非空時於 tours.group_code 不可重複
            'group_code' => ['nullable', 'string', 'max:50', 'unique:tours,group_code'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'destination' => ['required', 'string', 'max:255'],
            'depart_date' => ['required', 'date'],
            'days' => ['required', 'integer', 'min:1'],
            'tour_type' => ['required', Rule::enum(TourType::class)],
            'airline' => ['nullable', 'string', 'max:50'],
            'itinerary_url' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
