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

        if (! Schema::hasColumn('orders', 'loyalty_rewarded_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('loyalty_rewarded_at')->nullable()->after('points_discount');
            });
        }

        if (Schema::hasTable('loyalty_transactions')) {
            $orderIds = DB::table('loyalty_transactions')
                ->where('type', 'earn')
                ->whereNotNull('order_id')
                ->pluck('order_id')
                ->unique();

            if ($orderIds->isNotEmpty()) {
                DB::table('orders')
                    ->whereIn('id', $orderIds)
                    ->update(['loyalty_rewarded_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'loyalty_rewarded_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('loyalty_rewarded_at');
            });
        }
    }
};
