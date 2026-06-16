<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// 台灣國定假日（供工作日順延計算）
class Holiday extends Model
{
    use HasFactory;

    protected $fillable = ['date', 'name'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }
}
