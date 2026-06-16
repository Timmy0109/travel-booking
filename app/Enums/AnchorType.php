<?php

declare(strict_types=1);

namespace App\Enums;

// 客戶歸戶方式
enum AnchorType: string
{
    case LineUid = 'line_uid';
    case Phone = 'phone';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::LineUid => 'LINE UID',
            self::Phone => '電話',
            self::None => '無',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
