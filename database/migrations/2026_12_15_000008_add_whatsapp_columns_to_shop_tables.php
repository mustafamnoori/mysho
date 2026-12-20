<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'whatsapp_opt_in_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('whatsapp_opt_in_at')->nullable();
            });
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'whatsapp_opt_in')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('whatsapp_opt_in')->default(false);
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'low_stock_notified_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->timestamp('low_stock_notified_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'whatsapp_opt_in_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('whatsapp_opt_in_at');
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'whatsapp_opt_in')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('whatsapp_opt_in');
            });
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'low_stock_notified_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('low_stock_notified_at');
            });
        }
    }
};
