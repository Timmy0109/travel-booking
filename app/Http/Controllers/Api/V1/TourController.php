<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tour\StoreTourRequest;
use App\Http\Requests\Tour\UpdateTourRequest;
use App\Http\Resources\OrderTravelerResource;
use App\Http\Resources\TourResource;
use App\Models\OrderTraveler;
use App\Models\Tour;
use Illuminate\Http\Request;

// 行程／團：列表（建立訂單下拉）、CRUD 與出團名單
class TourController extends Controller
{
    // 行程列表；支援 ?search= 比對目的地或團號，依出發日排序，分頁 20 筆
    public function index(Request $request)
    {
        $query = Tour::query()->with('supplier');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('destination', 'like', "%{$search}%")
                    ->orWhere('group_code', 'like', "%{$search}%");
            });
        }

        $tours = $query->orderBy('depart_date')->paginate(20);

        return TourResource::collection($tours);
    }

    // 單筆行程
    public function show(Tour $tour)
    {
        return new TourResource($tour->load('supplier'));
    }

    // 建立行程
    public function store(StoreTourRequest $request)
    {
        $tour = Tour::create($request->validated());

        return (new TourResource($tour->load('supplier')))
            ->response()
            ->setStatusCode(201);
    }

    // 更新行程
    public function update(UpdateTourRequest $request, Tour $tour)
    {
        $tour->update($request->validated());

        return new TourResource($tour->load('supplier'));
    }

    // 出團名單：該團所有訂單旅客（含旅客遮罩資料、房型、餐食、人數類別）
    public function roster(Tour $tour)
    {
        $items = OrderTraveler::whereHas('order', fn ($q) => $q->where('tour_id', $tour->id))
            ->with(['traveler', 'order', 'item'])
            ->get();

        return response()->json([
            'tour' => new TourResource($tour->load('supplier')),
            'roster' => OrderTravelerResource::collection($items),
        ]);
    }
}
