<?php

declare(strict_types=1);

namespace App\Enums;

// 旅客人數類型
enum PaxType: string
{
    case Adult = 'adult';
    case NoBed = 'no_bed';
    case Infant = 'infant';
    case Join = 'join';

    public function label(): string
    {
        return match ($this) {
            self::Adult => '大人',
            self::NoBed => '不佔床',
            self::Infant => '嬰兒',
            self::Join => '參團',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
