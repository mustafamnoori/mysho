<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail_settings')) {
            return;
        }

        Schema::create('mail_settings', function (Blueprint $table) {
            $table->integer('id', true);

            // gmail | custom | resend | log
            $table->string('provider', 20)->default('log');

            $table->string('host', 255)->nullable();
            $table->integer('port')->nullable();
            // tls | ssl | none
            $table->string('scheme', 10)->nullable();
            $table->string('username', 255)->nullable();
            $table->text('password')->nullable();
            $table->text('api_key')->nullable();

            $table->string('from_address', 255)->nullable();
            $table->string('from_name', 255)->nullable();

            // هوية البريد
            $table->string('store_name', 100)->nullable();
            $table->string('brand_color', 7)->nullable();
            $table->string('support_email', 255)->nullable();
            $table->text('footer_text')->nullable();

            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
