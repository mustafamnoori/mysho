<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        if (! Schema::hasColumn('products', 'flash_sale_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('flash_sale_price', 10, 2)->nullable()->after('sale_price');
            });
        }

        if (! Schema::hasColumn('products', 'flash_sale_ends_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->timestamp('flash_sale_ends_at')->nullable()->after('flash_sale_price');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        if (Schema::hasColumn('products', 'flash_sale_ends_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('flash_sale_ends_at');
            });
        }

        if (Schema::hasColumn('products', 'flash_sale_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('flash_sale_price');
            });
        }
    }
};
