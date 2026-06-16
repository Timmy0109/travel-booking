<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// tours：行程／團（向承辦旅行社採購）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            // group_code 可為 null；非 null 時唯一（MySQL unique 容許多個 NULL）
            $table->string('group_code')->nullable()->unique();
            $table->foreignId('supplier_id')->constrained();
            $table->string('destination');
            $table->date('depart_date');
            $table->unsignedSmallInteger('days')->nullable();
            $table->string('tour_type')->default('group'); // group / flight / free
            $table->string('airline')->nullable();
            $table->string('itinerary_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tours');
    }
};
