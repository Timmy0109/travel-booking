<?php

namespace App\Http\Requests\Traveler;

use App\Enums\DataSource;
use App\Enums\OcrStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTravelerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'name_cn' => ['nullable', 'string', 'max:255'],
            'name_passport' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date'],
            'passport_no' => ['nullable', 'string', 'max:50'],
            'passport_expiry' => ['nullable', 'date'],
            'diet_needs' => ['nullable', 'string', 'max:255'],
            'room_pref' => ['nullable', 'string', 'max:255'],
            'seat_pref' => ['nullable', 'string', 'max:255'],
            'ocr_status' => ['nullable', Rule::enum(OcrStatus::class)],
            'data_source' => ['nullable', Rule::enum(DataSource::class)],
        ];
    }
}
