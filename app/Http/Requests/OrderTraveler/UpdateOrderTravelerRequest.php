<?php

namespace App\Http\Requests\OrderTraveler;

use App\Enums\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 更新訂單旅客（房型）指派：room_no／room_type／meal_note
class UpdateOrderTravelerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_no' => ['nullable', 'string', 'max:50'],
            'room_type' => ['sometimes', Rule::enum(RoomType::class)],
            'meal_note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
