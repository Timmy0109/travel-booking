<?php

namespace App\Services;

use App\Models\Order;

/**
 * 金流計算引擎（決策 9~11）。
 *
 * 依訂單三型（大人／不佔床／嬰兒）各自的「人數 × 客報／NET」，
 * 再加計 order_extras（kind＝fee 代收代付／cost 自吸成本），
 * 即時算出應收客人、應付旅行社、利潤等計算欄——這些欄位一律不落庫。
 *
 * 鐵律：
 *   - 金額全新台幣整數（INTEGER），計算全在後端完成，前端只顯示（加千分位）。
 *   - fee（代收代付）兩邊同增（應收＋fee、應付＋fee，pass-through），故利潤不含 fee。
 *   - cost（自吸成本）只扣利潤。
 *   - 無分潤佣金。
 *   - 取消訂單（cancelled=true）利潤恆計為 0。
 *   - 已收／未收尾款／未付餘額依賴 payments（區塊3 才實作），此處先回 null 佔位。
 */
class OrderCalculator
{
    /**
     * 計算單筆訂單的金流欄位。
     *
     * @return array{
     *     receivable: int,
     *     payable: int,
     *     profit: int,
     *     paid: null,
     *     unpaid_balance: null,
     *     unpaid_agency: null
     * }
     */
    public function calculate(Order $order): array
    {
        // 確保 extras 已載入（未 eager load 時補載一次，已載入則不重複查詢）
        $order->loadMissing('extras');

        // 三型客報合計：各型客報單價 × 各型人數
        $sumSell = $order->adult_sell * $order->adult_qty
            + $order->no_bed_sell * $order->no_bed_qty
            + $order->infant_sell * $order->infant_qty;

        // 三型 NET 合計：各型 NET 單價 × 各型人數
        $sumNet = $order->adult_net * $order->adult_qty
            + $order->no_bed_net * $order->no_bed_qty
            + $order->infant_net * $order->infant_qty;

        // 代收代付（fee）加總
        $sumFee = (int) $order->extras
            ->where('kind', 'fee')
            ->sum('amount');

        // 自吸成本（cost）加總
        $sumCost = (int) $order->extras
            ->where('kind', 'cost')
            ->sum('amount');

        // 應收客人 = 三型客報 + 代收代付
        $receivable = $sumSell + $sumFee;

        // 應付旅行社 = 三型 NET + 代收代付（決策B：fee 對旅行社亦同增，pass-through）
        $payable = $sumNet + $sumFee;

        // 利潤 = (客報 − NET) − 自吸成本；fee 兩邊同增故不計入；
        // 取消單利潤恆 0；無分潤佣金。
        $profit = $order->cancelled ? 0 : ($sumSell - $sumNet) - $sumCost;

        return [
            'receivable' => (int) $receivable,
            'payable' => (int) $payable,
            'profit' => (int) $profit,
            // 以下三項依賴 payments（區塊3），此處先回 null 佔位
            'paid' => null,
            'unpaid_balance' => null,
            'unpaid_agency' => null,
        ];
    }
}
