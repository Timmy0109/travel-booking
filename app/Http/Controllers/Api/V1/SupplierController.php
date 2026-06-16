<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\Request;

// 承辦旅行社：列表（建立訂單下拉）與設定頁的建立／更新
class SupplierController extends Controller
{
    // 承辦旅行社列表，依名稱排序
    public function index()
    {
        return SupplierResource::collection(Supplier::orderBy('name')->get());
    }

    // 建立承辦旅行社
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);

        return (new SupplierResource(Supplier::create($data)))
            ->response()
            ->setStatusCode(201);
    }

    // 更新承辦旅行社
    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $supplier->update($data);

        return new SupplierResource($supplier);
    }
}
