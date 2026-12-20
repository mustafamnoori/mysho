<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * تصحيح للجداول القديمة: كان جدول reviews موجوداً مسبقاً في بعض قواعد البيانات
 * بتصميم أقدم، فترحيل الإنشاء تخطّاه ولم يضف عمود is_approved والفهارس.
 * هذا الترحيل يضيف الناقص فقط دون حذف أي بيانات.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reviews')) {
            return;
        }

        if (! Schema::hasColumn('reviews', 'is_approved')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->boolean('is_approved')->default(true)->after('comment');
            });
        }

        $indexes = collect(Schema::getIndexes('reviews'))->pluck('name');
        $foreignKeys = collect(Schema::getForeignKeys('reviews'))->pluck('name');

        Schema::table('reviews', function (Blueprint $table) use ($indexes, $foreignKeys) {
            if (! $indexes->contains('reviews_user_id_product_id_unique')) {
                $table->unique(['user_id', 'product_id']);
            }

            if (! $indexes->contains('reviews_product_id_is_approved_index')) {
                $table->index(['product_id', 'is_approved']);
            }
        });

        // إضافة المفاتيح الأجنبية إن كانت مفقودة (تُتخطى في SQLite لأنها لا تدعم تعديل جدول قائم).
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('reviews', function (Blueprint $table) use ($foreignKeys) {
                if (! $foreignKeys->contains('reviews_product_id_foreign')) {
                    $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
                }

                if (! $foreignKeys->contains('reviews_user_id_foreign')) {
                    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        // لا شيء: إزالة العمود هنا قد تُفسد حالة الترحيلات على قواعد البيانات الجديدة.
    }
};
