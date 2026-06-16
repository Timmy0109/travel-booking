<?php

namespace App\Services;

use App\Enums\Counterparty;
use App\Enums\PaymentDirection;
use App\Enums\PaymentItem;
use App\Models\Order;

/**
 * 訂單金額計算（業務規則 1~5、8）。
 * 所有金額皆為新台幣整數（INTEGER），計算只在此後端 Service 完成，前端僅顯示。
 */
class OrderCalculator
{
    // 規則 1：訂單應收總額 = Σ(price_sell × qty) + Σ extra_fee
    public function receivable(Order $order): int
    {
        return (int) $order->items->sum(
            fn ($item) => $item->lineSell() + (int) $item->extra_fee
        );
    }

    // 規則 2：應付承辦旅行社 = Σ(price_net × qty) + Σ extra_cost（extra_cost 可為負＝收入）
    public function payableSupplier(Order $order): int
    {
        return (int) $order->items->sum(
            fn ($item) => $item->lineNet() + (int) $item->extra_cost
        );
    }

    // 規則 3：應付夥伴佣金 = partner_id 非空時 Σ((price_sell − price_partner) × qty)，直客為 0
    public function partnerCommission(Order $order): int
    {
        if ($order->isDirect()) {
            return 0;
        }

        return (int) $order->items->sum(fn ($item) => $item->lineCommission());
    }

    // 規則 4：真利潤 = 應收 − 應付旅行社 − 應付夥伴佣金；規則 8：取消訂單利潤計為 0
    public function profit(Order $order): int
    {
        if ($order->isCancelled()) {
            return 0;
        }

        return $this->receivable($order)
            - $this->payableSupplier($order)
            - $this->partnerCommission($order);
    }

    // 規則 5：未收尾款 = 應收 − Σ payments(in, customer, 非 refund)
    public function outstandingReceivable(Order $order): int
    {
        $paid = $order->payments
            ->where('direction', PaymentDirection::In)
            ->where('counterparty', Counterparty::Customer)
            ->where('item', '!=', PaymentItem::Refund)
            ->sum('amount');

        return $this->receivable($order) - (int) $paid;
    }

    // 規則 5：未付餘額 = 應付旅行社 − Σ payments(out, 對象=承辦旅行社)
    public function outstandingPayableSupplier(Order $order): int
    {
        $paid = $order->payments
            ->where('direction', PaymentDirection::Out)
            ->where('counterparty', Counterparty::Supplier)
            ->sum('amount');

        return $this->payableSupplier($order) - (int) $paid;
    }
}
