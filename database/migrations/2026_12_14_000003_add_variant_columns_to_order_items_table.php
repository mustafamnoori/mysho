<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'variant_id')) {
                $table->integer('variant_id')->nullable()->after('product_id');
            }

            if (! Schema::hasColumn('order_items', 'variant_label')) {
                $table->string('variant_label', 120)->nullable()->after('variant_id');
            }
        });

        // نحفظ وصف المتغير كنص حتى لا يضيع من الطلبات القديمة عند حذف المتغير.
        // SQLite لا يدعم إضافة قيود المفاتيح الأجنبية لجدول موجود، لذلك نتخطاها في الاختبارات.
        if (DB::getDriverName() !== 'sqlite'
            && Schema::hasColumn('order_items', 'variant_id')
            && Schema::hasTable('product_variants')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->foreign('variant_id')
                    ->references('id')
                    ->on('product_variants')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite' && Schema::hasColumn('order_items', 'variant_id')) {
                $table->dropForeign(['variant_id']);
            }

            if (Schema::hasColumn('order_items', 'variant_id')) {
                $table->dropColumn('variant_id');
            }

            if (Schema::hasColumn('order_items', 'variant_label')) {
                $table->dropColumn('variant_label');
            }
        });
    }
};
