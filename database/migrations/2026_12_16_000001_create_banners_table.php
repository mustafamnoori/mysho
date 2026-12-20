<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('banners')) {
            return;
        }

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('title');
            $table->string('badge')->nullable();
            $table->string('button_text')->nullable();
            $table->string('link_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // البانران الافتراضيان: نفس صور ونصوص السلايدر الذي كان مكتوباً في الكود.
        $now = now();

        DB::table('banners')->insert([
            [
                'image' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?q=80&w=2070&auto=format&fit=crop',
                'title' => 'تخفيضات تصل إلى 70%',
                'badge' => 'تشكيلة الموسم',
                'button_text' => 'تسوق الآن',
                'link_url' => '#products-grid',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1445205170230-053b83016050?q=80&w=2070&auto=format&fit=crop',
                'title' => 'وصل حديثاً',
                'badge' => null,
                'button_text' => 'اكتشف المزيد',
                'link_url' => '#products-grid',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
