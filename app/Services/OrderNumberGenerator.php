<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;

/**
 * 訂單編號產生器（純查詢邏輯、無狀態）。
 *
 * 編號格式：TTR{yy}-{4 位流水}，例如 TTR26-0001。
 *   yy   = 建立年（下單當年）末兩位
 *   流水 = 該年既有 order_no 中最大流水 +1，每年從 0001 起算、補零 4 位
 *
 * 併發安全：本服務僅查最大值產號，不自開 transaction；
 * 真正防撞由 orders.order_no 唯一約束擋下，呼叫端 store 撞號時重試即可。
 */
class OrderNumberGenerator
{
    /**
     * 產生下一個新訂單編號。
     *
     * @param  Carbon|null  $asOf  指定建立時點（供測試指定年份），預設 now()
     */
    public function next(?Carbon $asOf = null): string
    {
        // 兩位年（末兩位），例如 2026 → "26"
        $yy = ($asOf ?? Carbon::now())->format('y');

        $prefix = "TTR{$yy}-";

        // 撈出該年前綴的所有既有編號，取 "-" 之後的數字部分找最大流水。
        // 跨年時該年前綴查無資料，max 為 0，流水自然從 0001 起。
        $maxSeq = Order::query()
            ->where('order_no', 'like', $prefix.'%')
            ->pluck('order_no')
            ->map(fn (string $orderNo): int => (int) substr($orderNo, strlen($prefix)))
            ->max() ?? 0;

        return sprintf('TTR%s-%04d', $yy, $maxSeq + 1);
    }
}
