<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $target = DB::selectOne(
            'SELECT CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['users', 'role']
        );

        if (! $target || ! $target->charset || ! $target->collation) {
            return;
        }

        $current = DB::selectOne(
            'SELECT COLLATION_NAME AS collation
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['roles', 'key']
        );

        if ($current && $current->collation === $target->collation) {
            return;
        }

        $charset = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $target->charset);
        $collation = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $target->collation);

        DB::statement("ALTER TABLE `roles` MODIFY `key` VARCHAR(40) CHARACTER SET {$charset} COLLATE {$collation} NOT NULL");
    }

    public function down(): void
    {
        // تصحيح توافق الترميز مطلوب دائماً ولا يُعاد إلى حالة التعارض.
    }
};
