<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('city', 100)->unique();
            $table->decimal('cost', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('shipping_cost', 10, 2)->default(0)->after('total');
        });

        $cities = [
            ['city' => 'نينوى (الموصل)', 'cost' => 5.00],
            ['city' => 'بغداد', 'cost' => 8.00],
            ['city' => 'أربيل', 'cost' => 8.00],
            ['city' => 'السليمانية', 'cost' => 8.00],
            ['city' => 'دهوك', 'cost' => 8.00],
            ['city' => 'كركوك', 'cost' => 8.00],
            ['city' => 'صلاح الدين', 'cost' => 8.00],
            ['city' => 'الأنبار', 'cost' => 8.00],
            ['city' => 'ديالى', 'cost' => 8.00],
            ['city' => 'بابل', 'cost' => 8.00],
            ['city' => 'كربلاء', 'cost' => 8.00],
            ['city' => 'النجف', 'cost' => 8.00],
            ['city' => 'واسط', 'cost' => 8.00],
            ['city' => 'القادسية (الديوانية)', 'cost' => 8.00],
            ['city' => 'المثنى', 'cost' => 8.00],
            ['city' => 'ذي قار', 'cost' => 8.00],
            ['city' => 'ميسان', 'cost' => 8.00],
            ['city' => 'البصرة', 'cost' => 8.00],
        ];

        foreach ($cities as $item) {
            DB::table('shipping_zones')->insert([
                'city'       => $item['city'],
                'cost'       => $item['cost'],
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('shipping_cost');
        });
        Schema::dropIfExists('shipping_zones');
    }
};
