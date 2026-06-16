<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ChecksFreshness;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderItemRequest;
use App\Http\Requests\Order\UpdateOrderItemRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// 訂單明細的新增／更新／刪除。金額一律由 OrderResource 內的 Model 方法重算（規則 1~4），不自行計算
class OrderItemController extends Controller
{
    use ChecksFreshness;

    // 新增一筆明細，回父訂單（含重算後金額），201
    public function store(StoreOrderItemRequest $request, Order $order): JsonResponse
    {
        $order->items()->create($request->validated());

        return (new OrderResource($this->loadRelations($order)))->response()->setStatusCode(201);
    }

    // 更新單筆明細，回所屬父訂單（含重算後金額）
    public function update(UpdateOrderItemRequest $request, OrderItem $item): OrderResource
    {
        $this->assertFresh($item, $request); // D3：樂觀並發檢查

        $item->update($request->validated());

        return new OrderResource($this->loadRelations($item->order));
    }

    // 刪除明細：訂單至少需保留一筆明細
    public function destroy(Request $request, OrderItem $item): OrderResource
    {
        $this->assertFresh($item, $request); // D3：樂觀並發檢查

        $order = $item->order;

        if ($order->items()->count() <= 1) {
            abort(422, '訂單至少需保留一筆明細');
        }

        $item->delete();

        return new OrderResource($this->loadRelations($order));
    }

    // 載入轉 Resource 所需關聯（與 OrderController::loadRelations 一致）
    private function loadRelations(Order $order): Order
    {
        return $order->load(['customer.aliases', 'tour.supplier', 'staff', 'partner', 'items', 'payments']);
    }
}
