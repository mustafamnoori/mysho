<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders') || Schema::hasColumn('orders', 'admin_read_at')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('admin_read_at')->nullable()->after('whatsapp_opt_in')->index();
        });

        // الطلبات القديمة تُعتبر مقروءة حتى لا تظهر كلها كطلبات جديدة بعد التحديث.
        DB::table('orders')->whereNull('admin_read_at')->update([
            'admin_read_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'admin_read_at')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['admin_read_at']);
            $table->dropColumn('admin_read_at');
        });
    }
};
