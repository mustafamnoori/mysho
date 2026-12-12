<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            return;
        }

        Schema::create('orders', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id')->nullable();
            $table->string('order_number', 30)->nullable()->unique();
            $table->decimal('total', 10, 2)->nullable();
            $table->enum('status', ['pending', 'paid', 'shipped', 'delivered', 'cancelled'])->nullable()->default('pending');
            $table->json('shipping_address')->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('coupon_code', 50)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
