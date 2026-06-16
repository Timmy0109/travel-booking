<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * 資料庫備份指令：以 mysqldump 匯出整個資料庫並 gzip 壓縮，
 * 存放於 storage/app/backups/（透過 bind mount 對應到專案 ./storage）。
 * 預設保留 14 天，逾期自動清除。
 *
 * 用法：sail artisan backup:run
 * 排程：已於 routes/console.php 註冊每日 02:00 自動執行。
 */
class BackupRun extends Command
{
    protected $signature = 'backup:run {--keep-days=14 : 備份檔保留天數}';

    protected $description = '以 mysqldump 匯出資料庫並壓縮備份（每日排程）';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        // now() 在容器內使用 Asia/Taipei
        $stamp = now()->format('Ymd-His');
        $database = config('database.connections.mysql.database');
        $sqlFile = "{$dir}/backup-{$database}-{$stamp}.sql";
        $file = "{$sqlFile}.gz";

        $this->info("開始備份資料庫 [{$database}] → {$file}");

        // 第一步：mysqldump 直接寫入 .sql（不經 shell pipe，避免 dump 失敗被 gzip 的 exit 0 掩蓋）。
        // --no-tablespaces：sail 使用者無 PROCESS 權限，加此旗標避免警告。
        $dump = new Process([
            'mysqldump',
            '--host='.config('database.connections.mysql.host'),
            '--port='.config('database.connections.mysql.port'),
            '--user='.config('database.connections.mysql.username'),
            '--password='.config('database.connections.mysql.password'),
            '--single-transaction',
            '--quick',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--result-file='.$sqlFile,
            (string) $database,
        ]);
        $dump->setTimeout(600);
        $dump->run();

        if (! $dump->isSuccessful()) {
            File::delete($sqlFile);
            $this->error('備份失敗（mysqldump）：'.trim($dump->getErrorOutput()));
            $this->warn('若容器內無 mysqldump，請改用主機端 scripts/backup.sh（見 README）。');

            return self::FAILURE;
        }

        // 第二步：壓縮（gzip -f 會以 .gz 取代原 .sql）
        $gzip = new Process(['gzip', '-f', $sqlFile]);
        $gzip->setTimeout(120);
        $gzip->run();

        if (! $gzip->isSuccessful() || ! File::exists($file) || File::size($file) === 0) {
            $this->error('備份失敗（壓縮或產出檔為空）：'.trim($gzip->getErrorOutput()));

            return self::FAILURE;
        }

        $size = round(File::size($file) / 1024, 1);
        $this->info("備份完成（{$size} KB）");

        $this->pruneOldBackups($dir, (int) $this->option('keep-days'));

        return self::SUCCESS;
    }

    /** 清除超過保留天數的備份檔。 */
    protected function pruneOldBackups(string $dir, int $keepDays): void
    {
        $threshold = now()->subDays($keepDays)->getTimestamp();
        $removed = 0;

        foreach (File::glob("{$dir}/backup-*.sql.gz") as $path) {
            if (File::lastModified($path) < $threshold) {
                File::delete($path);
                $removed++;
            }
        }

        if ($removed > 0) {
            $this->info("已清除 {$removed} 個逾 {$keepDays} 天的舊備份。");
        }
    }
}
