<?php

declare(strict_types=1);

namespace App\Enums;

// 金流項目
enum PaymentItem: string
{
    case Deposit = 'deposit';
    case Balance = 'balance';
    case Commission = 'commission';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => '訂金',
            self::Balance => '尾款',
            self::Commission => '佣金',
            self::Refund => '退款',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
