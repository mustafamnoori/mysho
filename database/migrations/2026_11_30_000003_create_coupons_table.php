<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('coupons')) {
            return;
        }

        Schema::create('coupons', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('code', 50)->nullable()->unique();
            $table->enum('discount_type', ['percent', 'fixed'])->nullable();
            $table->decimal('value', 10, 2)->nullable();
            $table->decimal('min_order', 10, 2)->nullable()->default(0);
            $table->date('expires_at')->nullable();
            $table->integer('usage_limit')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unsignedInteger('used_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
