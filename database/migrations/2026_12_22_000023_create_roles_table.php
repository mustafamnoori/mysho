<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            return;
        }

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('label', 100);
            $table->string('description', 500)->nullable();
            $table->json('permissions')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        $now = now();
        $defaults = (array) config('permissions.roles', []);
        $order = 0;

        foreach (['admin', 'orders_staff', 'inventory_staff', 'content_manager'] as $key) {
            $isAdmin = $key === 'admin';

            DB::table('roles')->insert([
                'key' => $key,
                'label' => (string) config("permissions.role_labels.$key", $key),
                'description' => config("permissions.role_descriptions.$key"),
                'permissions' => $isAdmin ? null : json_encode($defaults[$key] ?? [], JSON_UNESCAPED_UNICODE),
                'is_locked' => $isAdmin,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $order++;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
