<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// passport_access_logs：護照完整值／圖檔的存取與刪除稽核（規則 9）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passport_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('traveler_id')->constrained('travelers')->cascadeOnDelete();
            $table->string('action'); // view_number / view_image / upload / delete_image
            $table->string('ip')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['traveler_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passport_access_logs');
    }
};
