<?php

declare(strict_types=1);

namespace App\Enums;

// 行程類型
enum TourType: string
{
    case Group = 'group';
    case Flight = 'flight';
    case Free = 'free';

    public function label(): string
    {
        return match ($this) {
            self::Group => '團體',
            self::Flight => '機票',
            self::Free => '自由行',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
