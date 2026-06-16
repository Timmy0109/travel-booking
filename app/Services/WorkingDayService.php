<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Holiday;
use Illuminate\Support\Carbon;

/**
 * 工作日計算（業務規則 6）。
 * expected_settle_date = customer_paid_date 加 N 個「工作日」，
 * 遇週六日與台灣國定假日（holidays 表）順延。
 * 付款方式天數：transfer N=2、card N=3、cash N=0（現金當日）。
 */
class WorkingDayService
{
    public function settleDaysFor(PaymentMethod $method): int
    {
        return match ($method) {
            PaymentMethod::Transfer => 2,
            PaymentMethod::Card => 3,
            PaymentMethod::Cash => 0,
        };
    }

    // 由付款日與付款方式推算預計撥款日
    public function expectedSettleDate(Carbon $paidDate, PaymentMethod $method): Carbon
    {
        $days = $this->settleDaysFor($method);

        if ($days === 0) {
            return $paidDate->copy();
        }

        return $this->addWorkingDays($paidDate, $days);
    }

    // 自起算日往後加 N 個工作日（跳過週末與國定假日）
    public function addWorkingDays(Carbon $start, int $days): Carbon
    {
        $date = $start->copy();
        $added = 0;

        while ($added < $days) {
            $date->addDay();
            if ($this->isWorkingDay($date)) {
                $added++;
            }
        }

        return $date;
    }

    public function isWorkingDay(Carbon $date): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        return ! $this->isHoliday($date);
    }

    public function isHoliday(Carbon $date): bool
    {
        return Holiday::whereDate('date', $date->toDateString())->exists();
    }
}
