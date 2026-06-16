<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Counterparty;
use App\Enums\PaymentDirection;
use App\Enums\PaymentMethod;
use App\Http\Concerns\ChecksFreshness;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\SerialNumberService;
use App\Services\WorkingDayService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class PaymentController extends Controller
{
    use ChecksFreshness;

    public function index(Order $order): AnonymousResourceCollection
    {
        return PaymentResource::collection($order->payments()->latest()->get());
    }

    // 跨訂單收款列表：?search= 比對所屬訂單 order_no、?status= 篩結算狀態
    public function all(Request $request): AnonymousResourceCollection
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $payments = Payment::query()
            ->with('order.customer')
            ->when($search, fn (Builder $q) => $q->whereHas(
                'order',
                fn (Builder $o) => $o->where('order_no', 'like', '%'.$search.'%')
            ))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->latest()
            ->paginate(20);

        return PaymentResource::collection($payments);
    }

    // 登記收款／撥款／付款
    public function store(StorePaymentRequest $request, Order $order): JsonResponse
    {
        $data = $request->validated();

        $payment = $order->payments()->make([
            'direction' => $data['direction'],
            'counterparty' => $data['counterparty'],
            'item' => $data['item'],
            'method' => $data['method'],
            'amount' => $data['amount'],
            'channel' => $data['channel'] ?? '六千金旅行社',
            'customer_paid_date' => $data['customer_paid_date'] ?? null,
            'bank_fee' => $data['bank_fee'] ?? 0,
        ]);

        // 規則 6：客戶付款（代收）自動推算預計撥款日（工作日順延）
        if ($data['direction'] === PaymentDirection::In->value
            && $data['counterparty'] === Counterparty::Customer->value
            && ! empty($data['customer_paid_date'])) {
            $payment->expected_settle_date = app(WorkingDayService::class)->expectedSettleDate(
                Carbon::parse($data['customer_paid_date']),
                PaymentMethod::from($data['method']),
            );
        }

        // 產出收據時寫入收據號 R{yy}-xxxx，並標記訂單已開立收據
        if ($request->boolean('issue_receipt')) {
            $payment->receipt_no = app(SerialNumberService::class)->nextReceiptNo();
        }

        $payment->save();

        if ($request->boolean('issue_receipt')) {
            $order->update(['receipt_issued' => true]);
        }

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    // 更新收款（標記結算、修正金額／付款方式等）
    public function update(UpdatePaymentRequest $request, Payment $payment): PaymentResource
    {
        $this->assertFresh($payment, $request); // D3：樂觀並發檢查

        $data = $request->validated();

        // 規則 6：客戶代收款若變更付款日或付款方式，需以工作日順延重算預計撥款日
        $needsRecalc = (array_key_exists('customer_paid_date', $data) || array_key_exists('method', $data))
            && $payment->direction === PaymentDirection::In
            && $payment->counterparty === Counterparty::Customer;

        $payment->fill($data);

        if ($needsRecalc) {
            $paidDate = $payment->customer_paid_date;

            // 有付款日才推算；付款方式以更新後的值為準（fill 後讀取）
            if ($paidDate) {
                $payment->expected_settle_date = app(WorkingDayService::class)->expectedSettleDate(
                    Carbon::parse($paidDate),
                    $payment->method,
                );
            }
        }

        $payment->save();

        return new PaymentResource($payment->load('order.customer'));
    }
}
