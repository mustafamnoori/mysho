<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gift_card_settings')) {
            return;
        }

        Schema::create('gift_card_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);

            // الحد الأدنى والأقصى لقيمة بطاقة الهدايا
            $table->decimal('min_amount', 12, 2)->default(5000);
            $table->decimal('max_amount', 12, 2)->default(500000);

            // مدة صلاحية البطاقة بالأيام (0 = بدون انتهاء)
            $table->unsignedInteger('expiry_days')->default(365);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_settings');
    }
};
