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
        $duplicates = DB::table('wishlists')
            ->select('id', 'user_id', 'product_id')
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($wishlist) => $wishlist->user_id . ':' . $wishlist->product_id);

        foreach ($duplicates as $rows) {
            if ($rows->count() < 2) {
                continue;
            }

            $rows->slice(1)->each(
                fn ($wishlist) => DB::table('wishlists')->where('id', $wishlist->id)->delete()
            );
        }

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
