<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_settings')) {
            return;
        }

        Schema::table('seo_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('seo_settings', 'contact_phone')) {
                $table->string('contact_phone', 40)->nullable();
            }
            if (! Schema::hasColumn('seo_settings', 'contact_email')) {
                $table->string('contact_email', 150)->nullable();
            }
            if (! Schema::hasColumn('seo_settings', 'social_facebook')) {
                $table->string('social_facebook', 255)->nullable();
            }
            if (! Schema::hasColumn('seo_settings', 'social_instagram')) {
                $table->string('social_instagram', 255)->nullable();
            }
            if (! Schema::hasColumn('seo_settings', 'social_tiktok')) {
                $table->string('social_tiktok', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('seo_settings')) {
            return;
        }

        Schema::table('seo_settings', function (Blueprint $table) {
            $columns = ['contact_phone', 'contact_email', 'social_facebook', 'social_instagram', 'social_tiktok'];

            foreach ($columns as $column) {
                if (Schema::hasColumn('seo_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
