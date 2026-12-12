<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wishlists')) {
            return;
        }

        // ملاحظة: أعمدة id في users/products من نوع int موقّع، لذا لا نستخدم foreignId() (bigint unsigned)
        Schema::create('wishlists', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('product_id');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
    }
};
