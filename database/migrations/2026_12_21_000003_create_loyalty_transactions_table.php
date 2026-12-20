<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('loyalty_transactions')) {
            return;
        }

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('order_id')->nullable();

            // earn | redeem | refund | reverse | adjust
            $table->string('type', 20);

            // قيمة الحركة بالإشارة: موجب إضافة، سالب خصم
            $table->integer('points');

            // رصيد العميل بعد تنفيذ الحركة (للاطلاع)
            $table->integer('balance_after')->nullable();

            $table->string('description', 255)->nullable();
            $table->integer('created_by')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['order_id', 'type']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
    }
};
