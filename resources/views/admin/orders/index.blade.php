@extends('layouts.admin')

@section('title', 'إدارة الطلبات | لوحة التحكم')

@section('content')
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">جميع الطلبات</h1>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                        <th class="p-4 font-bold rounded-r-xl">رقم الطلب</th>
                        <th class="p-4 font-bold">العميل</th>
                        <th class="p-4 font-bold">الإجمالي</th>
                        <th class="p-4 font-bold">الحالة</th>
                        <th class="p-4 font-bold">التاريخ</th>
                        <th class="p-4 font-bold rounded-l-xl">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <td class="p-4 font-bold text-sheinPink">{{ $order->order_number }}</td>
                            <td class="p-4 font-semibold text-gray-800 dark:text-gray-200">{{ $order->user ? $order->user->name : 'زائر' }}</td>
                            <td class="p-4 font-bold text-gray-900 dark:text-white">{{ number_format($order->total, 0) }} د.ع</td>
                            <td class="p-4">
                                @php
                                    $statusColors = ['pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400', 'paid' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400', 'shipped' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400', 'delivered' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400', 'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'];
                                    $statusNames = ['pending' => 'قيد الانتظار', 'paid' => 'تم الدفع', 'shipped' => 'تم الشحن', 'delivered' => 'تم التوصيل', 'cancelled' => 'ملغي'];
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusColors[$order->status] ?? 'bg-gray-100' }}">{{ $statusNames[$order->status] ?? $order->status }}</span>
                            </td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ $order->created_at->format('Y-m-d') }}</td>
                            <td class="p-4">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="bg-gray-900 dark:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-black transition">عرض التفاصيل</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد طلبات حتى الآن.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection