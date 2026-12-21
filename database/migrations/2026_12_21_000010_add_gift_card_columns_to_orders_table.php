<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        if (! Schema::hasColumn('orders', 'gift_card_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->integer('gift_card_id')->nullable()->after('coupon_code');
            });
        }

        if (! Schema::hasColumn('orders', 'gift_card_code')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('gift_card_code', 32)->nullable()->after('gift_card_id');
            });
        }

        if (! Schema::hasColumn('orders', 'gift_card_discount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('gift_card_discount', 12, 2)->default(0);
            });
        }

        // إضافة الفهارس والقيود على قواعد البيانات التي تدعمها (وليس SQLite)
        if (DB::getDriverName() !== 'sqlite'
            && Schema::hasColumn('orders', 'gift_card_id')
            && Schema::hasTable('gift_cards')) {
            try {
                Schema::table('orders', function (Blueprint $table) {
                    $table->index('gift_card_id');
                    $table->foreign('gift_card_id')
                        ->references('id')
                        ->on('gift_cards')
                        ->nullOnDelete();
                });
            } catch (\Throwable $e) {
                // تجاهل إن كانت القيود موجودة مسبقاً
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        if (Schema::hasColumn('orders', 'gift_card_id') && DB::getDriverName() !== 'sqlite') {
            try {
                Schema::table('orders', function (Blueprint $table) {
                    $table->dropForeign(['gift_card_id']);
                });
            } catch (\Throwable $e) {
                // تجاهل
            }
        }

        foreach (['gift_card_discount', 'gift_card_code', 'gift_card_id'] as $column) {
            if (Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
