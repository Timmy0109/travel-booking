<?php

namespace App\Console\Commands;

use App\Models\Holiday;
use Illuminate\Console\Command;

/**
 * 匯入年度國定假日（供工作日順延計算 expected_settle_date 使用）。
 * CSV 格式：每行 `date,name`（date 為 Y-m-d）；# 開頭為註解、空行與 header 會略過。
 *
 * 用法：sail artisan holidays:import database/data/holidays-2026.csv
 */
class HolidaysImport extends Command
{
    protected $signature = 'holidays:import {file : 假日 CSV 檔路徑（每行 date,name）}';

    protected $description = '匯入年度國定假日（供工作日順延計算）';

    public function handle(): int
    {
        $file = $this->argument('file');

        if (! is_file($file)) {
            $this->error("找不到檔案：{$file}");

            return self::FAILURE;
        }

        $count = 0;
        $handle = fopen($file, 'r');

        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            [$date, $name] = array_pad(explode(',', $line, 2), 2, null);
            $date = trim((string) $date);
            $name = trim((string) $name);

            if (strcasecmp($date, 'date') === 0) {
                continue; // 略過 header
            }

            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $this->warn("略過無效行：{$line}");

                continue;
            }

            Holiday::updateOrCreate(['date' => $date], ['name' => $name !== '' ? $name : '假日']);
            $count++;
        }

        fclose($handle);

        $this->info("已匯入／更新 {$count} 筆假日。");

        return self::SUCCESS;
    }
}
