<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 合作夥伴／分潤對象
class Partner extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'bank_account', 'note'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
