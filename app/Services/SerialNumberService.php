<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * 年度流水單號產生器。
 * order_no：TTR{yy}-{4位流水}；receipt_no：R{yy}-{4位流水}。
 * yy 為西元年後兩碼，流水每年從 0001 起算。
 * 註：唯一約束（order_no / receipt_no unique）為併發兜底，極端併發下由 DB 擋重覆。
 */
class SerialNumberService
{
    public function nextOrderNo(?Carbon $date = null): string
    {
        return $this->next('TTR', Order::query(), 'order_no', $date);
    }

    public function nextReceiptNo(?Carbon $date = null): string
    {
        return $this->next('R', Payment::query()->whereNotNull('receipt_no'), 'receipt_no', $date);
    }

    protected function next(string $code, Builder $query, string $column, ?Carbon $date): string
    {
        $date ??= now();
        $prefix = $code.$date->format('y').'-';

        $last = $query->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->value($column);

        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
