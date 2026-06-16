<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// customer_aliases：客戶別名（只增不改不刪；搜尋客戶須同時比對 display_name 與所有 alias_name）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('alias_name');
            $table->string('alias_type'); // line_nick / common / legacy
            $table->timestamps();

            $table->index('alias_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_aliases');
    }
};
