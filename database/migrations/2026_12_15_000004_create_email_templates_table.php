<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_templates')) {
            return;
        }

        Schema::create('email_templates', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('key', 50)->unique();

            $table->string('subject', 255);
            $table->string('heading', 255);
            $table->text('intro')->nullable();
            $table->text('body')->nullable();
            $table->string('cta_label', 100)->nullable();
            $table->text('footer_note')->nullable();

            // خيارات رسائل الطلب
            $table->boolean('show_items')->default(true);
            $table->boolean('show_address')->default(true);
            $table->string('subtotal_label', 50)->nullable();
            $table->string('shipping_label', 50)->nullable();
            $table->string('total_label', 50)->nullable();

            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
