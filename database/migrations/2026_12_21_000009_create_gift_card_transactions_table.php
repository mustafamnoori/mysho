<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gift_card_transactions')) {
            return;
        }

        Schema::create('gift_card_transactions', function (Blueprint $table) {
            $table->id();
            $table->integer('gift_card_id');
            $table->integer('order_id')->nullable();
            $table->integer('user_id')->nullable();

            // purchase | redeem | refund | adjust
            $table->string('type', 20);

            // قيمة الحركة بالإشارة: موجب إضافة للرصيد، سالب خصم منه
            $table->decimal('amount', 12, 2);

            // الرصيد المتبقي في البطاقة بعد الحركة
            $table->decimal('balance_after', 12, 2);
            $table->string('description', 255)->nullable();
            $table->integer('created_by')->nullable();
            $table->timestamps();

            $table->index(['gift_card_id', 'created_at']);
            $table->index(['order_id', 'type']);

            $table->foreign('gift_card_id')->references('id')->on('gift_cards')->cascadeOnDelete();
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_transactions');
    }
};
