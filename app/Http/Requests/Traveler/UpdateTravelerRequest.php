<?php

namespace App\Http\Requests\Traveler;

use App\Enums\DataSource;
use App\Enums\OcrStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 更新旅客非護照號碼欄位（護照號碼變更走 PassportController@updateNumber，需寫稽核 log）
class UpdateTravelerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // 全用 sometimes，支援部分欄位 PATCH 更新；不得含 passport_no（個資，另走稽核流程）
    public function rules(): array
    {
        return [
            'name_cn' => ['sometimes', 'string', 'max:255'],
            'name_passport' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date'],
            'passport_expiry' => ['nullable', 'date'],
            'diet_needs' => ['nullable', 'string', 'max:255'],
            'room_pref' => ['nullable', 'string', 'max:255'],
            'seat_pref' => ['nullable', 'string', 'max:255'],
            'ocr_status' => ['sometimes', Rule::enum(OcrStatus::class)],
            'data_source' => ['sometimes', Rule::enum(DataSource::class)],
        ];
    }
}
