<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PartnerResource;
use App\Models\Partner;
use Illuminate\Http\Request;

// 合作夥伴／分潤對象：列表（建立訂單下拉）與設定頁的建立／更新
class PartnerController extends Controller
{
    // 合作夥伴列表，依名稱排序
    public function index()
    {
        return PartnerResource::collection(Partner::orderBy('name')->get());
    }

    // 建立合作夥伴
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'bank_account' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string'],
        ]);

        return (new PartnerResource(Partner::create($data)))
            ->response()
            ->setStatusCode(201);
    }

    // 更新合作夥伴
    public function update(Request $request, Partner $partner)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'bank_account' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string'],
        ]);

        $partner->update($data);

        return new PartnerResource($partner);
    }
}
