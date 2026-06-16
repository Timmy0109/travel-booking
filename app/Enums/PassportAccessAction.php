<?php

declare(strict_types=1);

namespace App\Enums;

// 護照存取／刪除動作（access log 用）
enum PassportAccessAction: string
{
    case ViewNumber = 'view_number';
    case ViewImage = 'view_image';
    case Upload = 'upload';
    case DeleteImage = 'delete_image';
    case EditNumber = 'edit_number';

    public function label(): string
    {
        return match ($this) {
            self::ViewNumber => '檢視護照號碼',
            self::ViewImage => '檢視護照圖檔',
            self::Upload => '上傳護照圖檔',
            self::DeleteImage => '刪除護照圖檔',
            self::EditNumber => '編輯號碼',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
