<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referrals')) {
            return;
        }

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();

            // صاحب رابط الإحالة والعميل الجديد المدعو
            $table->integer('referrer_id');
            $table->integer('referred_id')->unique();
            $table->string('referral_code', 20);

            // pending | rewarded | reversed
            $table->string('status', 20)->default('pending');

            // الطلب الأول الذي منح المكافأة
            $table->integer('order_id')->nullable();

            // النقاط الممنوحة فعلياً لكل طرف (لعكسها بدقة عند الإلغاء)
            $table->unsignedInteger('referrer_points')->default(0);
            $table->unsignedInteger('referred_points')->default(0);

            $table->timestamp('rewarded_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
