<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_status_events')) {
            Schema::create('order_status_events', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('order_id');
                $table->string('status', 20);
                $table->string('note', 255)->nullable();
                $table->integer('created_by')->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();

                $table->index(['order_id', 'created_at']);
                $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            });
        }

        // نعبّئ سجل الطلبات القديمة حتى لا تظهر بدون شريط زمني.
        if (Schema::hasTable('orders') && DB::table('order_status_events')->count() === 0) {
            DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) {
                $rows = [];

                foreach ($orders as $order) {
                    $createdAt = $order->created_at ?? now();

                    $rows[] = [
                        'order_id' => $order->id,
                        'status' => 'pending',
                        'note' => 'تم إنشاء الطلب',
                        'created_at' => $createdAt,
                    ];

                    if ($order->status && $order->status !== 'pending') {
                        $rows[] = [
                            'order_id' => $order->id,
                            'status' => $order->status,
                            'note' => null,
                            'created_at' => $order->updated_at ?? $createdAt,
                        ];
                    }
                }

                if ($rows !== []) {
                    DB::table('order_status_events')->insert($rows);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_events');
    }
};
