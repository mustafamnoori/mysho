<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_settings')) {
            return;
        }

        Schema::create('whatsapp_settings', function (Blueprint $table) {
            $table->integer('id', true);

            // log | ultramsg | cloud
            $table->string('provider', 20)->default('log');

            // Meta WhatsApp Cloud API
            $table->string('phone_number_id', 50)->nullable();
            $table->string('waba_id', 50)->nullable();
            $table->text('access_token')->nullable();
            $table->string('verify_token', 100)->nullable();
            $table->string('api_version', 10)->default('v23.0');

            // UltraMsg (QR)
            $table->string('instance_id', 50)->nullable();
            $table->text('instance_token')->nullable();

            // إعدادات عامة
            $table->string('country_code', 5)->default('964');
            $table->string('admin_phone', 20)->nullable();
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->string('store_name', 100)->nullable();

            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_settings');
    }
};
