<?php

declare(strict_types=1);

namespace App\Enums;

// 客戶別名類型
enum AliasType: string
{
    case LineNick = 'line_nick';
    case Common = 'common';
    case Legacy = 'legacy';

    public function label(): string
    {
        return match ($this) {
            self::LineNick => 'LINE 暱稱',
            self::Common => '常用名',
            self::Legacy => '舊名',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
