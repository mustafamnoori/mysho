<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referral_settings')) {
            return;
        }

        Schema::create('referral_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);

            // نقاط مكافأة صاحب رابط الإحالة عند أول طلب للعميل المدعو
            $table->unsignedInteger('referrer_points')->default(100);

            // نقاط مكافأة العميل المدعو عند أول طلب له
            $table->unsignedInteger('referred_points')->default(50);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_settings');
    }
};
