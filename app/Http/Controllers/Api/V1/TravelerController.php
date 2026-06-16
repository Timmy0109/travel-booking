<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Traveler\StoreTravelerRequest;
use App\Http\Requests\Traveler\UpdateTravelerRequest;
use App\Http\Resources\TravelerResource;
use App\Models\Customer;
use App\Models\Traveler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TravelerController extends Controller
{
    // 一頁式旅客列表（護照一律遮罩）：可用 ?search= 比對中文名／護照名或客戶 display_name
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->query('search');

        $travelers = Traveler::with('customer')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name_cn', 'like', "%{$search}%")
                        ->orWhere('name_passport', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('display_name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20);

        return TravelerResource::collection($travelers);
    }

    public function store(StoreTravelerRequest $request): JsonResponse
    {
        $traveler = Traveler::create($request->validated());

        return (new TravelerResource($traveler))->response()->setStatusCode(201);
    }

    public function show(Traveler $traveler): TravelerResource
    {
        return new TravelerResource($traveler);
    }

    // 更新旅客非護照號碼欄位；護照號碼變更另走 PassportController@updateNumber（需稽核 log）
    public function update(UpdateTravelerRequest $request, Traveler $traveler): TravelerResource
    {
        $traveler->update($request->validated());

        return new TravelerResource($traveler->load('customer'));
    }

    // 某客戶名下的旅客（護照一律遮罩）
    public function indexByCustomer(Customer $customer): AnonymousResourceCollection
    {
        return TravelerResource::collection($customer->travelers()->latest()->get());
    }
}
