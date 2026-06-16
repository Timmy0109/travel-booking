<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoomType;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderTraveler\UpdateOrderTravelerRequest;
use App\Http\Resources\OrderTravelerResource;
use App\Models\Order;
use App\Models\OrderTraveler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

// 訂單旅客（房型）指派的維護：指派旅客至訂單、調整房型／餐食、移除指派
class OrderTravelerController extends Controller
{
    // 指派旅客至訂單明細，並設定房號／房型／餐食備註
    public function store(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'traveler_id' => ['required', 'exists:travelers,id'],
            'item_id' => ['required', 'exists:order_items,id'],
            'room_no' => ['nullable', 'string', 'max:50'],
            'room_type' => ['nullable', Rule::enum(RoomType::class)],
            'meal_note' => ['nullable', 'string', 'max:255'],
        ]);

        // 強制歸屬於路由上的 order，避免跨單指派
        $orderTraveler = $order->orderTravelers()->create($validated);

        return (new OrderTravelerResource($orderTraveler->load(['traveler', 'order', 'item'])))
            ->response()
            ->setStatusCode(201);
    }

    // 更新房號／房型／餐食備註
    public function update(UpdateOrderTravelerRequest $request, OrderTraveler $orderTraveler): OrderTravelerResource
    {
        $orderTraveler->update($request->validated());

        return new OrderTravelerResource($orderTraveler->load(['traveler', 'order', 'item']));
    }

    // 移除旅客指派
    public function destroy(OrderTraveler $orderTraveler): Response
    {
        $orderTraveler->delete();

        return response()->noContent();
    }
}
