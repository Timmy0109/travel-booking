<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立 orders（訂單主體，去正規化）資料表。
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();          // 訂單編號，全系統唯一

            $table->date('depart_date')->nullable();       // 出發日期
            $table->string('destination')->nullable();     // 目的地
            $table->string('group_code')->nullable();      // 團號

            // 下單的旅行社；有訂單參照時禁止刪除旅行社
            $table->foreignId('agency_id')->nullable()->constrained()->restrictOnDelete();
            // 該旅行社的訂單業務窗口；有訂單參照時禁止刪除窗口
            $table->foreignId('agency_contact_id')->nullable()->constrained()->restrictOnDelete();
            // 客人（必填）；有訂單參照時禁止刪除客人
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            // 作業流程狀態；流程刪除時清空此欄
            $table->foreignId('workflow_status_id')->nullable()->constrained()->nullOnDelete();

            // 三型人數（大人／不佔床／嬰兒）
            $table->integer('adult_qty')->default(0);
            $table->integer('no_bed_qty')->default(0);
            $table->integer('infant_qty')->default(0);

            // 三型客報（賣給客人的單價）
            $table->integer('adult_sell')->default(0);
            $table->integer('no_bed_sell')->default(0);
            $table->integer('infant_sell')->default(0);

            // 三型 NET（付給旅行社的單價）
            $table->integer('adult_net')->default(0);
            $table->integer('no_bed_net')->default(0);
            $table->integer('infant_net')->default(0);

            $table->string('status')->nullable();          // 訂單狀態文字
            $table->boolean('cancelled')->default(false);  // 訂單取消（獨立旗標）
            $table->text('notes')->nullable();             // 備註
            $table->timestamps();

            $table->index('depart_date');  // 主表預設依出發日期排序
            $table->index('cancelled');    // 依取消旗標篩選
        });
    }

    /**
     * 還原：移除 orders 資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
