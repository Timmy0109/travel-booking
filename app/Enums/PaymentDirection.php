<?php

declare(strict_types=1);

namespace App\Enums;

// 金流方向
enum PaymentDirection: string
{
    case In = 'in';
    case Out = 'out';

    public function label(): string
    {
        return match ($this) {
            self::In => '收入',
            self::Out => '支出',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
