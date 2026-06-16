<?php

namespace App\Http\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

// 輕量樂觀並發（D3）：client 帶 expected_updated_at，與實體現值不符＝已被他人更新 → 409
trait ChecksFreshness
{
    protected function assertFresh(Model $model, Request $request): void
    {
        $expected = $request->input('expected_updated_at');

        // 未帶則略過檢查（向後相容；前端金流編輯一律帶值）
        if ($expected !== null && $model->updated_at?->format('Y-m-d H:i:s') !== $expected) {
            abort(409, '資料已被他人更新，請重新整理');
        }
    }
}
