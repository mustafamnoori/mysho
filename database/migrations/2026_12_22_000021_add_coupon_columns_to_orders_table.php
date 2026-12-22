<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        if (! Schema::hasColumn('orders', 'coupon_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->integer('coupon_id')->nullable();
            });
        }

        if (! Schema::hasColumn('orders', 'coupon_discount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('coupon_discount', 10, 2)->nullable();
            });
        }

        if (! Schema::hasColumn('orders', 'coupon_free_shipping')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('coupon_free_shipping')->default(false);
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->index('coupon_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'coupon_id')) {
                $table->dropIndex(['coupon_id']);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            foreach (['coupon_id', 'coupon_discount', 'coupon_free_shipping'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
