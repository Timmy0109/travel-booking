<?php

namespace Database\Seeders;

use App\Models\WorkflowStatus;
use Illuminate\Database\Seeder;

// 建立預設六種訂單作業流程狀態（可於系統內自增其他選項）
class WorkflowStatusSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            '說資(未下)',
            '客戶名單(未給)',
            '客戶名單(補辦)',
            '客戶簽證資料',
            'TKT(未下)',
            '已完成',
        ];

        foreach ($defaults as $index => $name) {
            // firstOrCreate 確保可重複執行不會重覆建立
            WorkflowStatus::firstOrCreate(
                ['name' => $name],
                ['sort' => $index + 1] // sort 1~6
            );
        }
    }
}
