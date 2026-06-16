<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// customers：客戶歸戶主檔
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            // 歸戶依據：目前以私人 LINE 群組經營、無 OA，預設 phone；line_user_id 欄位保留待未來導入 OA
            $table->string('anchor_type')->default('phone'); // line_uid / phone / none
            $table->string('line_user_id')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->string('real_name')->nullable();
            $table->string('display_name'); // 主要稱呼
            $table->string('source')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
