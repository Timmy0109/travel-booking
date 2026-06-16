<?php

declare(strict_types=1);

namespace App\Enums;

// 房型
enum RoomType: string
{
    case Twin = 'twin';
    case Double = 'double';
    case Triple = 'triple';
    case Single = 'single';
    case Any = 'any';

    public function label(): string
    {
        return match ($this) {
            self::Twin => '雙床',
            self::Double => '大床',
            self::Triple => '三人房',
            self::Single => '單人房',
            self::Any => '不指定',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
