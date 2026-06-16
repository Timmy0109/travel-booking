<?php

namespace App\Console\Commands;

use App\Services\PassportService;
use Illuminate\Console\Command;

/**
 * 排程刪除逾保留期的護照圖檔（規則 9）。
 * 回團日 + 保留天數已過者刪除圖檔，護照號碼保留，並寫刪除紀錄（access log）。
 *
 * 用法：sail artisan passports:purge-images [--days=]
 * 預設天數取 config('passport.image_retention_days')（預設 365）。
 */
class PassportsPurgeImages extends Command
{
    protected $signature = 'passports:purge-images {--days= : 保留天數（預設取 config/passport.php）}';

    protected $description = '刪除逾保留期的護照圖檔（號碼保留）';

    public function handle(PassportService $passport): int
    {
        $days = $this->option('days') !== null
            ? (int) $this->option('days')
            : (int) config('passport.image_retention_days', 365);

        $count = $passport->purgeExpired($days);

        $this->info("已刪除 {$count} 筆逾保留期（{$days} 天）的護照圖檔，護照號碼保留。");

        return self::SUCCESS;
    }
}
