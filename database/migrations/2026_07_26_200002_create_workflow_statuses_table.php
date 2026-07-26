<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立 workflow_statuses（訂單作業流程，可自增下拉選項）資料表。
     */
    public function up(): void
    {
        Schema::create('workflow_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();     // 流程名稱，全系統唯一
            $table->integer('sort')->default(0);  // 下拉排序（小→大）
            $table->timestamps();
        });
    }

    /**
     * 還原：移除 workflow_statuses 資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_statuses');
    }
};
