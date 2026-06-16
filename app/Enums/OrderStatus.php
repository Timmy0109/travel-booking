<?php

declare(strict_types=1);

namespace App\Enums;

// 訂單狀態
enum OrderStatus: string
{
    case Inquiry = 'inquiry';
    case DepositPaid = 'deposit_paid';
    case BalancePaid = 'balance_paid';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Inquiry => '詢問中',
            self::DepositPaid => '已付訂金',
            self::BalancePaid => '已付尾款',
            self::Completed => '已完成',
            self::Cancelled => '已取消',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
