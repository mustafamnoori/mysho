<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. تنظيف أي تكرار محتمل في المفضلة قبل إضافة القيد الفريد
        DB::statement('
            DELETE w1 FROM wishlists w1
            INNER JOIN wishlists w2
            WHERE w1.id > w2.id
              AND w1.user_id = w2.user_id
              AND w1.product_id = w2.product_id
        ');

        Schema::table('wishlists', function (Blueprint $table) {
            $table->unique(['user_id', 'product_id'], 'wishlists_user_product_unique');
        });

        // 2. إضافة فهارس لتسريع الفلترة والترتيب في الطلبات والمنتجات
        Schema::table('orders', function (Blueprint $table) {
            $table->index('status', 'orders_status_index');
            $table->index('created_at', 'orders_created_at_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index('is_featured', 'products_is_featured_index');
            $table->index('created_at', 'products_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('wishlists', function (Blueprint $table) {
            $table->dropUnique('wishlists_user_product_unique');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_index');
            $table->dropIndex('orders_created_at_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_is_featured_index');
            $table->dropIndex('products_created_at_index');
        });
    }
};
