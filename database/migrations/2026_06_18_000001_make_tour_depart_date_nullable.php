<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 舊資料匯入：詢價階段訂單可能尚無出發日期，故 depart_date 允許為空
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->date('depart_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->date('depart_date')->nullable(false)->change();
        });
    }
};
