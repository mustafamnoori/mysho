<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_templates')) {
            return;
        }

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('key', 50)->unique();

            // Meta: اسم القالب المعتمد واللغة
            $table->string('template_name', 100)->nullable();
            $table->string('language', 10)->default('ar');

            // UltraMsg: النص الحر القابل للتعديل
            $table->text('body')->nullable();

            // ترتيب المتغيّرات المرسلة إلى Meta: ["name", "order_number"]
            $table->json('params')->nullable();

            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
