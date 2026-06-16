<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 承辦旅行社
class Supplier extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'contact_name', 'contact_phone'];

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }
}
