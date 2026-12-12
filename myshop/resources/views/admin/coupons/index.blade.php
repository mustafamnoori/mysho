@extends('layouts.admin')

@section('title', 'إدارة الكوبونات | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">كوبونات الخصم</h1>
            <a href="{{ route('admin.coupons.create') }}" class="bg-sheinPink hover:bg-red-600 text-white px-5 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> إضافة كوبون
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">الكود</th>
                        <th class="p-4 font-bold">النوع</th>
                        <th class="p-4 font-bold">القيمة</th>
                        <th class="p-4 font-bold">أقل مبلغ</th>
                        <th class="p-4 font-bold">الانتهاء</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $coupon)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <td class="p-4 font-bold text-sheinPink tracking-wider">{{ $coupon->code }}</td>
                            <td class="p-4 text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $coupon->discount_type == 'percent' ? 'نسبة مئوية (%)' : 'مبلغ ثابت (د.ع)' }}</td>
                            <td class="p-4 font-bold text-gray-900 dark:text-white">{{ $coupon->value }}</td>
                            <td class="p-4 font-semibold text-gray-700 dark:text-gray-300">{{ number_format($coupon->min_order, 0) }} د.ع</td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ $coupon->expires_at ?? 'غير محدد' }}</td>
                            <td class="p-4">
                                <form action="{{ route('admin.coupons.destroy', $coupon->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-2 rounded-lg hover:bg-red-100 transition" title="حذف"><i class="fa-solid fa-trash-can"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد كوبونات حالياً.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection