<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_messages')) {
            return;
        }

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->integer('id', true);

            $table->string('provider', 20)->default('log');
            $table->string('template_key', 50)->nullable();
            $table->string('recipient', 20);
            $table->string('status', 20)->default('sent');
            $table->text('body')->nullable();
            $table->json('variables')->nullable();
            $table->text('error')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();

            $table->timestamps();

            $table->index('recipient');
            $table->index('status');
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
