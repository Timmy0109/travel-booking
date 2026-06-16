<?php

namespace App\Models;

use App\Enums\DataSource;
use App\Enums\OcrStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

// 旅客資料（護照個資加密儲存）
class Traveler extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id', 'name_cn', 'name_passport', 'birthday',
        'passport_no', 'passport_expiry', 'diet_needs', 'room_pref',
        'seat_pref', 'passport_img_path', 'ocr_status', 'data_source',
    ];

    protected function casts(): array
    {
        return [
            // 護照號碼與圖檔路徑以 Laravel encrypted cast 加密儲存
            'passport_no' => 'encrypted',
            'passport_img_path' => 'encrypted',
            'birthday' => 'date:Y-m-d',
            'passport_expiry' => 'date:Y-m-d',
            'ocr_status' => OcrStatus::class,
            'data_source' => DataSource::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderTravelers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderTraveler::class);
    }

    // 最後回團日：所有參團 tour 的回國日最大值（無參團回 null）
    public function lastReturnDate(): ?\Illuminate\Support\Carbon
    {
        return $this->orderTravelers()
            ->with('order.tour')
            ->get()
            ->map(fn ($ot) => $ot->order?->tour?->returnDate())
            ->filter()
            ->max();
    }

    public function hasPassportImage(): bool
    {
        return filled($this->passport_img_path);
    }

    // 遮罩後的護照號碼（列表 API 用，如 31******9）：保留前 2 碼與末 1 碼
    protected function maskedPassportNo(): Attribute
    {
        return Attribute::get(function (): ?string {
            $no = $this->passport_no;
            if (blank($no)) {
                return null;
            }
            $len = mb_strlen($no);
            if ($len <= 3) {
                return str_repeat('*', $len);
            }

            return mb_substr($no, 0, 2).str_repeat('*', $len - 3).mb_substr($no, -1);
        });
    }
}
