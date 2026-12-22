<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('coupon_product')) {
            Schema::create('coupon_product', function (Blueprint $table) {
                $table->id();
                $table->integer('coupon_id');
                $table->integer('product_id');

                $table->unique(['coupon_id', 'product_id']);
                $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
                $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('coupon_category')) {
            Schema::create('coupon_category', function (Blueprint $table) {
                $table->id();
                $table->integer('coupon_id');
                $table->integer('category_id');

                $table->unique(['coupon_id', 'category_id']);
                $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
                $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('coupon_usages')) {
            Schema::create('coupon_usages', function (Blueprint $table) {
                $table->id();
                $table->integer('coupon_id');
                $table->integer('user_id')->nullable();
                $table->integer('order_id');
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->decimal('shipping_discount', 10, 2)->default(0);
                $table->timestamps();

                $table->unique('order_id');
                $table->index(['coupon_id', 'user_id']);
                $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
                $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('coupon_category');
        Schema::dropIfExists('coupon_product');
    }
};
