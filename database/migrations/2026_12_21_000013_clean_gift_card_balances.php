<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gift_cards')) {
            return;
        }

        DB::table('gift_cards')
            ->where('balance', '<', 0)
            ->update(['balance' => 0]);

        DB::table('gift_cards')
            ->where(function ($query) {
                $query->where('status', 'active')
                    ->where(function ($balanceQuery) {
                        $balanceQuery->whereNull('balance')
                            ->orWhere('balance', '<=', 0.009);
                    });
            })
            ->update([
                'status' => 'used',
                'redeemed_at' => now(),
            ]);
    }

    public function down(): void
    {
        // لا يُعاد رصيد بطاقة نظيفاً إلى البطاقة في عملية الرجوع.
    }
};
