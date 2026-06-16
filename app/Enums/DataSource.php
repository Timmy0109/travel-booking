<?php

declare(strict_types=1);

namespace App\Enums;

// 旅客資料來源
enum DataSource: string
{
    case Ocr = 'ocr';
    case Manual = 'manual';
    case Agency = 'agency';

    public function label(): string
    {
        return match ($this) {
            self::Ocr => 'OCR',
            self::Manual => '手動',
            self::Agency => '旅行社',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
