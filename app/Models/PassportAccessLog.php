<?php

namespace App\Models;

use App\Enums\PassportAccessAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 護照存取／刪除稽核紀錄（規則 9）
class PassportAccessLog extends Model
{
    // 只記 created_at（建表時 useCurrent）
    public $timestamps = false;

    protected $fillable = ['user_id', 'traveler_id', 'action', 'ip', 'created_at'];

    protected function casts(): array
    {
        return [
            'action' => PassportAccessAction::class,
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function traveler(): BelongsTo
    {
        return $this->belongsTo(Traveler::class);
    }
}
