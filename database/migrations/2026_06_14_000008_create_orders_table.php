<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// orders：訂單主檔（order_no 格式 TTR{yy}-{4位流水}）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('tour_id')->constrained();
            $table->foreignId('staff_id')->constrained('staff');
            // partner_id 為 null＝直客
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->string('status')->default('inquiry'); // inquiry / deposit_paid / balance_paid / completed / cancelled
            $table->boolean('contract_signed')->default(false);
            $table->boolean('receipt_issued')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
