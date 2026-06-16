<?php

declare(strict_types=1);

namespace App\Enums;

// 金流對象
enum Counterparty: string
{
    case Customer = 'customer';
    case Supplier = 'supplier';
    case Partner = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::Customer => '客戶',
            self::Supplier => '承辦旅行社',
            self::Partner => '夥伴',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
