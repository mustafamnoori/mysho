<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seo_settings')) {
            return;
        }

        Schema::create('seo_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('allow_indexing')->default(true);

            // بيانات الموقع الأساسية لمحركات البحث
            $table->string('site_name', 100)->default('متجري');
            $table->string('site_title', 180)->default('متجري | أحدث صيحات الموضة');
            $table->text('site_description')->nullable();
            $table->text('site_keywords')->nullable();

            // صورة المشاركة (Open Graph / Twitter) وبيانات التحقق
            $table->string('og_image')->nullable();
            $table->string('twitter_handle', 50)->nullable();
            $table->string('google_site_verification', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_settings');
    }
};
