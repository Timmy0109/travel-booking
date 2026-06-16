<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// order_travelers：訂單與旅客、明細的對應（房型／房號／餐食）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_travelers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('traveler_id')->constrained();
            $table->foreignId('item_id')->constrained('order_items')->cascadeOnDelete();
            $table->string('room_no')->nullable();
            $table->string('room_type')->default('any'); // twin / double / triple / single / any
            $table->string('meal_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_travelers');
    }
};
