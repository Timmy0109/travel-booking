<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderExtraRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderExtra;
use Illuminate\Http\JsonResponse;

/**
 * 訂單額外費用/成本明細（order_extras）CRUD。
 *
 * 變更後一律回傳所屬訂單的最新完整形狀（含重算後的 calc），
 * 讓前端主表在側滑面板加/減 fee/cost 後能即時連動應收/應付/利潤。
 */
class OrderExtraController extends Controller
{
    // 回傳所屬訂單時需帶的關聯，與 OrderController 一致
    private const RELATIONS = ['agency', 'agencyContact', 'customer', 'workflowStatus', 'extras'];

    /**
     * 列出某訂單的所有明細。
     */
    public function index(Order $order): JsonResponse
    {
        $extras = $order->extras()
            ->orderBy('id')
            ->get()
            ->map(fn (OrderExtra $extra): array => [
                'id' => $extra->id,
                'kind' => $extra->kind,
                'name' => $extra->name,
                'amount' => (int) $extra->amount,
            ])
            ->values();

        return response()->json(['data' => $extras]);
    }

    /**
     * 於某訂單新增一筆明細，回傳該訂單最新形狀。
     */
    public function store(StoreOrderExtraRequest $request, Order $order): JsonResponse
    {
        $order->extras()->create($request->validated());

        return $this->orderResponse($order, 201);
    }

    /**
     * 更新明細（PUT，全欄替換），回傳所屬訂單最新形狀。
     */
    public function update(StoreOrderExtraRequest $request, OrderExtra $orderExtra): JsonResponse
    {
        $orderExtra->update($request->validated());

        return $this->orderResponse($orderExtra->order, 200);
    }

    /**
     * 刪除明細，回傳所屬訂單最新形狀。
     */
    public function destroy(OrderExtra $orderExtra): JsonResponse
    {
        // 先取所屬訂單再刪除，刪後仍能回該訂單重算後的 calc
        $order = $orderExtra->order;
        $orderExtra->delete();

        return $this->orderResponse($order, 200);
    }

    /**
     * 重新載入關聯後，以 OrderResource 產出訂單最新形狀。
     */
    private function orderResponse(Order $order, int $status): JsonResponse
    {
        $order->load(self::RELATIONS);

        return OrderResource::make($order)->response()->setStatusCode($status);
    }
}
