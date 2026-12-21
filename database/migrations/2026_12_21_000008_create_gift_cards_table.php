<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gift_cards')) {
            return;
        }

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('code', 32)->unique();

            // الرصيد عند الإصدار والرصيد المتبقي حالياً
            $table->decimal('initial_balance', 12, 2);
            $table->decimal('balance', 12, 2)->default(0);

            // active | used | disabled (الانتهاء يُحسب من expires_at)
            $table->string('status', 20)->default('active');

            // المشتري (من دفع قيمة البطاقة)
            $table->integer('purchaser_id')->nullable();

            // المستلم إن كان لديه حساب بالبريد، أو عند الشراء لنفسه
            $table->integer('recipient_user_id')->nullable();
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_email', 190)->nullable();
            $table->string('sender_name', 120)->nullable();
            $table->text('message')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();

            $table->index(['purchaser_id', 'status']);
            $table->index(['recipient_user_id', 'status']);
            $table->index('recipient_email');
            $table->index('expires_at');

            $table->foreign('purchaser_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('recipient_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_cards');
    }
};
