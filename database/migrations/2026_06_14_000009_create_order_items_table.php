<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// order_items：訂單明細（每筆金額一律 INTEGER 新台幣整數）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('batch_no')->default('1');
            $table->string('pax_type')->default('adult'); // adult / no_bed / infant / join（需可擴充）
            $table->unsignedInteger('qty')->default(1);
            $table->integer('price_sell')->default(0);            // 售價
            $table->integer('price_partner')->nullable();         // 給夥伴的價（直客為 null）
            $table->integer('price_net')->default(0);             // 應付承辦旅行社的 NET
            $table->integer('extra_fee')->default(0);             // 額外收客費用（計入應收）
            $table->integer('extra_cost')->default(0);            // 額外成本，可為負＝收入（如向客收刷卡手續費）
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
