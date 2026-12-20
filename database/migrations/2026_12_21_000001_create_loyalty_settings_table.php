<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('loyalty_settings')) {
            return;
        }

        Schema::create('loyalty_settings', function (Blueprint $table) {
            $table->integer('id', true);
            $table->boolean('is_enabled')->default(true);

            // عدد النقاط المكتسبة عن كل 1,000 د.ع من قيمة المنتجات بعد الخصومات
            $table->decimal('earn_rate', 8, 2)->default(5);

            // قيمة النقطة بالدينار عند استبدالها كخصم
            $table->decimal('point_value', 10, 2)->default(1);

            // الحد الأدنى لعدد النقاط التي يمكن استبدالها في الطلب
            $table->unsignedInteger('min_redeem_points')->default(100);

            // أقصى نسبة من قيمة الطلب (بعد الكوبون) يمكن تغطيتها بالنقاط
            $table->unsignedInteger('max_redeem_percent')->default(50);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_settings');
    }
};
