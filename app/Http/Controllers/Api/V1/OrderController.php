<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Order;
use App\Services\OrderNumberGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * 客人報名表主表（orders）——區塊 2 的核心 API。
 *
 * 「客人報名表」是唯一主表：本 controller 產出的每列形狀（見 OrderResource）
 * 供前端 v-data-table 直接渲染與格內編輯；金額計算全在後端（OrderCalculator），前端只顯示。
 */
class OrderController extends Controller
{
    // 每列必帶的關聯，統一 eager load 避免 N+1 並供 OrderResource 使用
    private const RELATIONS = ['agency', 'agencyContact', 'customer', 'workflowStatus', 'extras'];

    // 允許排序的欄位白名單（預設 depart_date），避免任意欄位注入
    private const SORTABLE = [
        'depart_date', 'order_no', 'destination', 'group_code',
        'status', 'cancelled', 'created_at', 'updated_at',
    ];

    // 注入訂單編號產生器（撞唯一約束時 store 重試）
    public function __construct(private OrderNumberGenerator $numberGenerator) {}

    /**
     * 主表清單：篩選（status/日期區間/agency）、全域搜尋 q、欄頭排序。
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Order::query()->with(self::RELATIONS);

        // status 篩選：可多值（陣列或逗號分隔）
        if ($request->filled('status')) {
            $query->whereIn('status', $this->splitMulti($request->query('status')));
        }

        // 出發日期區間
        if ($request->filled('date_from')) {
            $query->whereDate('depart_date', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('depart_date', '<=', $request->query('date_to'));
        }

        // 指定旅行社
        if ($request->filled('agency_id')) {
            $query->where('agency_id', $request->query('agency_id'));
        }

        // 全域搜尋 q：order_no / group_code / 客戶 name / depart_date
        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('order_no', 'like', "%{$q}%")
                    ->orWhere('group_code', 'like', "%{$q}%")
                    ->orWhere('depart_date', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            });
        }

        // 排序：白名單防注入，預設 depart_date 舊→新（asc）
        $sortBy = (string) $request->query('sort_by', 'depart_date');
        if (! in_array($sortBy, self::SORTABLE, true)) {
            $sortBy = 'depart_date';
        }
        $sortDir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortBy, $sortDir);

        return OrderResource::collection($query->get());
    }

    /**
     * 建立訂單（彈窗新增）。客人可用既有 customer_id 或新 customer_name；order_no 後端自動編。
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();

        // 客人：優先用既有 customer_id；否則以 customer_name 建立新 Customer（歸戶事後可再合併）
        if (empty($data['customer_id'] ?? null)) {
            $customer = Customer::create(['name' => $data['customer_name']]);
            $data['customer_id'] = $customer->id;
        }
        unset($data['customer_name']);

        $order = $this->createWithUniqueOrderNo($data);
        $order->load(self::RELATIONS);

        return OrderResource::make($order)->response()->setStatusCode(201);
    }

    /**
     * 格內單欄更新（PATCH）：接受可編輯欄位子集，回傳該列最新形狀（含即時 calc）。
     */
    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        $order->update($request->validated());
        $order->load(self::RELATIONS);

        return OrderResource::make($order)->response();
    }

    /**
     * 訂單取消／復原：設定 cancelled 旗標；取消後利潤恆計為 0（見 OrderCalculator）。
     */
    public function cancel(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'cancelled' => ['required', 'boolean'],
        ]);

        $order->update(['cancelled' => $validated['cancelled']]);
        $order->load(self::RELATIONS);

        return OrderResource::make($order)->response();
    }

    /**
     * 刪除訂單（DB cascade 會一併刪除其 order_extras）。
     */
    public function destroy(Order $order): JsonResponse
    {
        $order->delete();

        return response()->json(['message' => '已刪除']);
    }

    /**
     * 以自動產號建立訂單；撞 order_no 唯一約束時重試最多 3 次。
     *
     * @param  array<string, mixed>  $data
     */
    private function createWithUniqueOrderNo(array $data): Order
    {
        for ($attempt = 1; ; $attempt++) {
            $data['order_no'] = $this->numberGenerator->next();

            try {
                return Order::create($data);
            } catch (QueryException $e) {
                // 僅唯一約束衝突且未達重試上限才續試，其餘直接拋出
                if ($attempt >= 3 || ! $this->isUniqueViolation($e)) {
                    throw $e;
                }
            }
        }
    }

    /**
     * 判斷是否為唯一約束衝突（SQLSTATE 23000）。
     */
    private function isUniqueViolation(QueryException $e): bool
    {
        return $e->getCode() === '23000'
            || str_contains(strtoupper($e->getMessage()), 'UNIQUE');
    }

    /**
     * 將多值查詢參數（陣列或逗號分隔字串）正規化為去空白、去空值的陣列。
     *
     * @param  mixed  $value
     * @return list<string>
     */
    private function splitMulti($value): array
    {
        $items = is_array($value)
            ? $value
            : explode(',', (string) $value);

        return array_values(array_filter(
            array_map(fn ($v): string => trim((string) $v), $items),
            fn (string $v): bool => $v !== '',
        ));
    }
}
