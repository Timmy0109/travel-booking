<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立 agencies（下單的旅行社）資料表。
     */
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();   // 旅行社名稱，全系統唯一
            $table->string('note')->nullable(); // 備註
            $table->timestamps();
        });
    }

    /**
     * 還原：移除 agencies 資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('agencies');
    }
};
