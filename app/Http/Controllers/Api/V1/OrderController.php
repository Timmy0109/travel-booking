<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Concerns\ChecksFreshness;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\SerialNumberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    use ChecksFreshness;

    // 全域搜尋：order_no、group_code、客戶 display_name／別名、旅客姓名、出發日期
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->query('search');

        $orders = Order::query()
            ->with(['customer', 'tour', 'staff', 'partner', 'items', 'payments'])
            ->when($search, function (Builder $q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('order_no', 'like', $like)
                    ->orWhereHas('tour', fn (Builder $t) => $t->where('group_code', 'like', $like)->orWhere('depart_date', $search))
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('display_name', 'like', $like)
                        ->orWhereHas('aliases', fn (Builder $a) => $a->where('alias_name', 'like', $like)))
                    ->orWhereHas('orderTravelers.traveler', fn (Builder $tr) => $tr->where('name_cn', 'like', $like)->orWhere('name_passport', 'like', $like));
            })
            ->latest()
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();

        $order = DB::transaction(function () use ($data) {
            $order = Order::create([
                'order_no' => app(SerialNumberService::class)->nextOrderNo(),
                'customer_id' => $data['customer_id'],
                'tour_id' => $data['tour_id'],
                'staff_id' => $data['staff_id'],
                'partner_id' => $data['partner_id'] ?? null,
                'status' => $data['status'] ?? OrderStatus::Inquiry->value,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create($item);
            }

            return $order;
        });

        return (new OrderResource($this->loadRelations($order)))->response()->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($this->loadRelations($order));
    }

    // 更新訂單欄位（合約／收據旗標、備註、夥伴、業務、狀態）
    // 金額一律由 OrderResource 內的 Model 方法重算，這裡不自行計算
    public function update(UpdateOrderRequest $request, Order $order): OrderResource
    {
        $this->assertFresh($order, $request); // D3：樂觀並發檢查

        $order->update($request->validated());

        return new OrderResource($this->loadRelations($order));
    }

    // 更新訂單狀態（如 inquiry → deposit_paid → ... → cancelled）
    public function updateStatus(Request $request, Order $order): OrderResource
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $order->update($validated);

        return new OrderResource($this->loadRelations($order));
    }

    protected function loadRelations(Order $order): Order
    {
        return $order->load(['customer.aliases', 'tour.supplier', 'staff', 'partner', 'items', 'payments']);
    }
}
