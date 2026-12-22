<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('coupons')) {
            return;
        }

        Schema::table('coupons', function (Blueprint $table) {
            if (! Schema::hasColumn('coupons', 'description')) {
                $table->string('description')->nullable();
            }
            if (! Schema::hasColumn('coupons', 'starts_at')) {
                $table->date('starts_at')->nullable();
            }
            if (! Schema::hasColumn('coupons', 'max_discount')) {
                $table->decimal('max_discount', 10, 2)->nullable();
            }
            if (! Schema::hasColumn('coupons', 'max_uses_per_user')) {
                $table->unsignedInteger('max_uses_per_user')->nullable();
            }
            if (! Schema::hasColumn('coupons', 'first_order_only')) {
                $table->boolean('first_order_only')->default(false);
            }
            if (! Schema::hasColumn('coupons', 'apply_to')) {
                $table->string('apply_to', 20)->default('all');
            }
            if (! Schema::hasColumn('coupons', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        // تحويل نوع الخصم من enum إلى نص لدعم كوبون «الشحن المجاني» إضافة إلى النسبة والمبلغ الثابت.
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('discount_type', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('coupons')) {
            return;
        }

        DB::table('coupons')
            ->where('discount_type', 'free_shipping')
            ->update(['discount_type' => 'fixed', 'value' => 0]);

        Schema::table('coupons', function (Blueprint $table) {
            $table->enum('discount_type', ['percent', 'fixed'])->nullable()->change();
        });

        Schema::table('coupons', function (Blueprint $table) {
            foreach (['description', 'starts_at', 'max_discount', 'max_uses_per_user', 'first_order_only', 'apply_to', 'is_active'] as $column) {
                if (Schema::hasColumn('coupons', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
