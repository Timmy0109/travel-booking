<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立 agency_contacts（各旅行社的訂單業務窗口＝LINE 名）資料表。
     */
    public function up(): void
    {
        Schema::create('agency_contacts', function (Blueprint $table) {
            $table->id();
            // 所屬旅行社；旅行社刪除時一併刪除其窗口
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->string('line_name');        // 窗口的 LINE 名
            $table->string('note')->nullable(); // 備註
            $table->timestamps();

            // 同一旅行社底下的 LINE 名不可重複
            $table->unique(['agency_id', 'line_name']);
        });
    }

    /**
     * 還原：移除 agency_contacts 資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('agency_contacts');
    }
};
