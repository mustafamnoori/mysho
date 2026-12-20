<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('addresses')) {
            return;
        }

        // ملاحظة: معرّفات users/shipping_zones من نوع int، لذلك نستخدم integer بدل foreignId.
        Schema::create('addresses', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->string('label', 50)->nullable();
            $table->string('recipient_name', 255);
            $table->string('phone', 20);
            $table->integer('shipping_zone_id')->nullable();
            $table->string('city', 100);
            $table->text('address');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('shipping_zone_id')->references('id')->on('shipping_zones')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
