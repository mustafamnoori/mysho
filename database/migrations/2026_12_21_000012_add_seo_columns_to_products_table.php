<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'meta_title' => fn (Blueprint $table) => $table->string('meta_title', 255)->nullable(),
            'meta_description' => fn (Blueprint $table) => $table->text('meta_description')->nullable(),
            'meta_keywords' => fn (Blueprint $table) => $table->string('meta_keywords', 500)->nullable(),
        ];

        foreach ($columns as $column => $callback) {
            if (! Schema::hasColumn('products', $column)) {
                Schema::table('products', function (Blueprint $table) use ($callback) {
                    $callback($table);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['meta_title', 'meta_description', 'meta_keywords'] as $column) {
            if (Schema::hasColumn('products', $column)) {
                Schema::table('products', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
