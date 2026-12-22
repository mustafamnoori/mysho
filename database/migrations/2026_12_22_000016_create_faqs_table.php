<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('faqs')) {
            Schema::create('faqs', function (Blueprint $table) {
                $table->id();
                $table->string('question', 255);
                $table->text('answer');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->timestamps();

                $table->index(['is_published', 'sort_order']);
            });
        }

        // أسئلة شائعة افتراضية قابلة للتعديل من لوحة الإدارة.
        if (DB::table('faqs')->count() === 0) {
            $now = now();
            $rows = [
                [
                    'question' => 'كم تستغرق مدة التوصيل؟',
                    'answer' => 'تستغرق مدة التوصيل عادةً من 2 إلى 5 أيام عمل حسب المحافظة. ستجد تفاصيل أكثر في صفحة سياسة الشحن والتوصيل.',
                    'sort_order' => 1,
                ],
                [
                    'question' => 'كيف يمكنني متابعة حالة طلبي؟',
                    'answer' => 'بعد تسجيل الدخول، انتقل إلى صفحة «طلباتي» واضغط على الطلب المطلوب لمشاهدة مراحل الطلب وحالته الحالية.',
                    'sort_order' => 2,
                ],
                [
                    'question' => 'ما هي طرق الدفع المتاحة؟',
                    'answer' => 'الدفع متاح حالياً عند الاستلام، ويمكنك استخدام الكوبونات ونقاط الولاء وبطاقات الهدايا للخصم من قيمة الطلب.',
                    'sort_order' => 3,
                ],
                [
                    'question' => 'هل يمكنني استبدال أو إرجاع المنتج؟',
                    'answer' => 'نعم، يمكنك طلب الاستبدال أو الإرجاع خلال 7 أيام من الاستلام بشرط أن يكون المنتج بحالته الأصلية وغير مستخدم. راجع صفحة سياسة الاستبدال والاسترجاع للتفاصيل.',
                    'sort_order' => 4,
                ],
                [
                    'question' => 'كيف أحصل على نقاط الولاء وكيف أستخدمها؟',
                    'answer' => 'تحصل على نقاط الولاء تلقائياً بعد تأكيد الدفع أو استلام الطلب، ويمكنك استبدالها كخصم عند إتمام أي طلب جديد من صفحة السلة أو الدفع.',
                    'sort_order' => 5,
                ],
                [
                    'question' => 'كيف أستخدم بطاقة الهدايا؟',
                    'answer' => 'أدخل كود بطاقة الهدايا في صفحة السلة ثم اضغط «تطبيق» ليُخصم رصيدها من قيمة طلبك، ويمكنك إصدار بطاقة هدايا جديدة من صفحة «بطاقات الهدايا» باستخدام نقاط الولاء.',
                    'sort_order' => 6,
                ],
            ];

            foreach ($rows as $row) {
                DB::table('faqs')->insert(array_merge($row, [
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
