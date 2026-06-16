<?php

namespace App\Services;

use App\Enums\PassportAccessAction;
use App\Models\PassportAccessLog;
use App\Models\Traveler;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 護照個資處理（規則 9）：加密上傳、授權讀取、access log、保留期刪除。
 * 護照圖檔內容以 Crypt 加密後存於 private disk；每次讀取/上傳/刪除都寫 access log。
 */
class PassportService
{
    protected function disk(): string
    {
        return config('passport.disk', 'local');
    }

    public function log(Traveler $traveler, PassportAccessAction $action, ?User $user, ?string $ip = null): void
    {
        PassportAccessLog::create([
            'user_id' => $user?->id,
            'traveler_id' => $traveler->id,
            'action' => $action->value,
            'ip' => $ip,
        ]);
    }

    // 上傳護照圖檔：內容加密後存 private disk，更新路徑並寫 log
    public function storeImage(Traveler $traveler, UploadedFile $file, ?User $user, ?string $ip = null): string
    {
        if ($traveler->hasPassportImage()) {
            Storage::disk($this->disk())->delete($traveler->passport_img_path);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = "passports/{$traveler->id}/".Str::uuid()->toString().'.'.$ext;

        Storage::disk($this->disk())->put($path, Crypt::encrypt($file->getContent()));

        $traveler->passport_img_path = $path;
        $traveler->save();

        $this->log($traveler, PassportAccessAction::Upload, $user, $ip);

        return $path;
    }

    // 讀取護照圖檔：解密後回 [二進位內容, mime]
    public function readImage(Traveler $traveler, ?User $user, ?string $ip = null): array
    {
        $this->log($traveler, PassportAccessAction::ViewImage, $user, $ip);

        $binary = Crypt::decrypt(Storage::disk($this->disk())->get($traveler->passport_img_path));

        return [$binary, $this->mimeFromPath($traveler->passport_img_path)];
    }

    // 讀取完整護照號碼
    public function readNumber(Traveler $traveler, ?User $user, ?string $ip = null): ?string
    {
        $this->log($traveler, PassportAccessAction::ViewNumber, $user, $ip);

        return $traveler->passport_no;
    }

    // 刪除護照圖檔（保留護照號碼），並寫刪除紀錄
    public function deleteImage(Traveler $traveler, ?User $user, ?string $ip = null): void
    {
        if (! $traveler->hasPassportImage()) {
            return;
        }

        Storage::disk($this->disk())->delete($traveler->passport_img_path);
        $traveler->passport_img_path = null;
        $traveler->save();

        $this->log($traveler, PassportAccessAction::DeleteImage, $user, $ip);
    }

    // 排程刪除：回團日 + $days 已過者刪圖（號碼保留）。回傳刪除數。
    public function purgeExpired(int $days, ?Closure $onDelete = null): int
    {
        $count = 0;

        Traveler::whereNotNull('passport_img_path')->chunkById(100, function ($travelers) use ($days, &$count, $onDelete) {
            foreach ($travelers as $traveler) {
                $return = $traveler->lastReturnDate();
                if ($return && $return->copy()->addDays($days)->startOfDay()->isPast()) {
                    $this->deleteImage($traveler, null, null);
                    $count++;
                    $onDelete && $onDelete($traveler);
                }
            }
        });

        return $count;
    }

    protected function mimeFromPath(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            default => 'application/octet-stream',
        };
    }
}
