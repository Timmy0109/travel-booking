<?php

namespace App\Models;

use App\Enums\AnchorType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// 客戶歸戶主檔
class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'anchor_type', 'line_user_id', 'phone', 'real_name',
        'display_name', 'source', 'tags',
    ];

    protected function casts(): array
    {
        return [
            'anchor_type' => AnchorType::class,
            'tags' => 'array',
        ];
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(CustomerAlias::class);
    }

    public function travelers(): HasMany
    {
        return $this->hasMany(Traveler::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // 搜尋客戶：同時比對 display_name、real_name、phone 與所有別名 alias_name
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('display_name', 'like', $like)
                ->orWhere('real_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhereHas('aliases', fn (Builder $a) => $a->where('alias_name', 'like', $like));
        });
    }
}
