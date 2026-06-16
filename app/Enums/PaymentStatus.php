<?php

declare(strict_types=1);

namespace App\Enums;

// 金流結算狀態
enum PaymentStatus: string
{
    case PendingSettle = 'pending_settle';
    case Settled = 'settled';
    case PaidSupplier = 'paid_supplier';

    public function label(): string
    {
        return match ($this) {
            self::PendingSettle => '待結算',
            self::Settled => '已結算',
            self::PaidSupplier => '已付供應商',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
