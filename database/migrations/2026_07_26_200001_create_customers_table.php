<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立 customers（客人）資料表。
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');             // 客人姓名
            // 事後合併重複客人用：指向被歸戶到的主客人（自參照）；主客人刪除時清空此欄
            $table->foreignId('merged_into_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('note')->nullable(); // 備註
            $table->timestamps();
        });
    }

    /**
     * 還原：移除 customers 資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
