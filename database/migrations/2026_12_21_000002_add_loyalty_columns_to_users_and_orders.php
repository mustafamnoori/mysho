<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'loyalty_points')) {
            Schema::table('users', function (Blueprint $table) {
                // رصيد النقاط الحالي (قد يصبح سالباً مؤقتاً إذا سُحبت نقاط طلب ملغي بعد استهلاكها)
                $table->integer('loyalty_points')->default(0)->index();
            });
        }

        if (Schema::hasTable('orders')) {
            if (! Schema::hasColumn('orders', 'points_earned')) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->integer('points_earned')->default(0);
                });
            }

            if (! Schema::hasColumn('orders', 'points_redeemed')) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->integer('points_redeemed')->default(0);
                });
            }

            if (! Schema::hasColumn('orders', 'points_discount')) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->decimal('points_discount', 10, 2)->default(0);
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'loyalty_points')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['loyalty_points']);
                $table->dropColumn('loyalty_points');
            });
        }

        if (Schema::hasTable('orders')) {
            foreach (['points_earned', 'points_redeemed', 'points_discount'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    Schema::table('orders', function (Blueprint $table) use ($column) {
                        $table->dropColumn($column);
                    });
                }
            }
        }
    }
};
