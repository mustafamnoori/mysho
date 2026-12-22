<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (! Schema::hasColumn('users', 'permissions')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('permissions')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }

        // توسيع عمود الدور من enum إلى نص لدعم أدوار الموظفين الجديدة.
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->nullable()->default('customer')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        DB::table('users')
            ->whereNotIn('role', ['customer', 'admin', 'vendor'])
            ->update(['role' => 'customer']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['customer', 'admin', 'vendor'])->nullable()->default('customer')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['permissions', 'is_active'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
