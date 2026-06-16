<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// payments：三段金流紀錄（receipt_no 格式 R{yy}-{4位流水}，產出收據時寫入）
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('direction');     // in / out
            $table->string('counterparty');  // customer / supplier / partner
            $table->string('item');          // deposit / balance / commission / refund
            $table->string('method');        // transfer / card / cash
            $table->string('channel')->default('六千金旅行社');
            $table->integer('amount')->default(0);
            $table->date('customer_paid_date')->nullable();
            $table->date('expected_settle_date')->nullable();
            $table->date('settled_date')->nullable();
            $table->integer('bank_fee')->default(0);
            $table->string('receipt_no')->nullable()->unique();
            $table->string('status')->default('pending_settle'); // pending_settle / settled / paid_supplier
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
