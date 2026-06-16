<?php

declare(strict_types=1);

namespace App\Enums;

// 付款方式
enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Card = 'card';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => '匯款',
            self::Card => '刷卡',
            self::Cash => '現金',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
