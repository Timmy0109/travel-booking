<?php

declare(strict_types=1);

namespace App\Enums;

// 護照 OCR 辨識狀態
enum OcrStatus: string
{
    case Verified = 'verified';
    case Pending = 'pending';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Verified => '已驗證',
            self::Pending => '待處理',
            self::Manual => '人工',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
