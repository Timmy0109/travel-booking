<?php

namespace App\Models;

use App\Enums\AliasType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 客戶別名（只增不改不刪）
class CustomerAlias extends Model
{
    use HasFactory;

    protected $fillable = ['customer_id', 'alias_name', 'alias_type'];

    protected function casts(): array
    {
        return [
            'alias_type' => AliasType::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
