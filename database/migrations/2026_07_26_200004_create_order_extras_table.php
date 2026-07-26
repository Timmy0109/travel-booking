<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立 order_extras（額外費用/成本明細）資料表。
     */
    public function up(): void
    {
        Schema::create('order_extras', function (Blueprint $table) {
            $table->id();
            // 所屬訂單；訂單刪除時一併刪除其明細
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // 種類：fee＝代收代付、cost＝自吸成本
            $table->enum('kind', ['fee', 'cost']);
            $table->string('name');               // 名目
            $table->integer('amount')->default(0); // 金額（新台幣整數）
            $table->timestamps();
        });
    }

    /**
     * 還原：移除 order_extras 資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('order_extras');
    }
};
