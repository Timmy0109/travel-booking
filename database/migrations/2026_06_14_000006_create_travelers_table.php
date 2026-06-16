<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// travelers：旅客資料（護照個資加密儲存）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travelers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('name_cn')->nullable();
            $table->string('name_passport')->nullable();
            $table->date('birthday')->nullable();
            // passport_no、passport_img_path 以 Laravel encrypted cast 加密，欄位需用 text 容納密文
            $table->text('passport_no')->nullable();
            $table->date('passport_expiry')->nullable();
            $table->string('diet_needs')->nullable();
            $table->string('room_pref')->nullable();
            $table->string('seat_pref')->nullable();
            $table->text('passport_img_path')->nullable();
            $table->string('ocr_status')->default('pending');   // verified / pending / manual
            $table->string('data_source')->default('manual');   // ocr / manual / agency
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travelers');
    }
};
