<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * 訂單作業流程狀態（可自增下拉選項）。
 */
class WorkflowStatus extends Model
{
    /** @use HasFactory<\Database\Factories\WorkflowStatusFactory> */
    use HasFactory;

    /**
     * 可批量賦值欄位。
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'sort',
    ];

    /**
     * 屬性轉型。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'sort' => 'integer',
    ];
}
