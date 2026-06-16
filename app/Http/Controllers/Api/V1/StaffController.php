<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffResource;
use App\Models\Staff;
use Illuminate\Http\Request;

// 承辦業務：列表（建立訂單下拉）與設定頁的建立／更新
class StaffController extends Controller
{
    // 承辦業務列表，依名稱排序
    public function index()
    {
        return StaffResource::collection(Staff::orderBy('name')->get());
    }

    // 建立承辦業務
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        return (new StaffResource(Staff::create($data)))
            ->response()
            ->setStatusCode(201);
    }

    // 更新承辦業務
    public function update(Request $request, Staff $staff)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        $staff->update($data);

        return new StaffResource($staff);
    }
}
