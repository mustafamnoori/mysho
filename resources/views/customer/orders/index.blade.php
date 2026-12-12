@extends('layouts.store')

@section('content')
    <div class="container mx-auto px-4 py-12">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-8">طلباتي</h1>

        @if($orders->isEmpty())
            <div class="bg-white dark:bg-sheinDark p-16 text-center rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
                <i class="fa-solid fa-box-open text-6xl text-gray-300 dark:text-gray-600 mb-6"></i>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-4">لا توجد طلبات سابقة!</h2>
                <p class="text-gray-500 dark:text-gray-400 mb-8">يبدو أنك لم تقم بأي طلبات حتى الآن.</p>
                <a href="{{ route('products.index') }}" class="inline-block bg-sheinPink hover:bg-red-600 text-white px-8 py-3 rounded-full font-bold transition shadow-lg">تصفح المنتجات</a>
            </div>
        @else
            <div class="bg-white dark:bg-sheinDark rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-right border-collapse min-w-[600px]">
                        <thead>
                            <tr class="bg-sheinLight dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-sm">
                                <th class="p-4 font-bold">رقم الطلب</th>
                                <th class="p-4 font-bold">التاريخ</th>
                                <th class="p-4 font-bold">الإجمالي</th>
                                <th class="p-4 font-bold">الحالة</th>
                                <th class="p-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                                <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                                    <td class="p-4 font-bold text-sheinPink">{{ $order->order_number }}</td>
                                    <td class="p-4 text-sm text-gray-600 dark:text-gray-400">{{ $order->created_at->format('Y-m-d') }}</td>
                                    <td class="p-4 font-bold text-gray-900 dark:text-white">{{ number_format($order->total, 0) }} د.ع</td>
                                    <td class="p-4">
                                        @php
                                            $statusColors = ['pending' => 'bg-yellow-100 text-yellow-700', 'paid' => 'bg-blue-100 text-blue-700', 'shipped' => 'bg-purple-100 text-purple-700', 'delivered' => 'bg-green-100 text-green-700', 'cancelled' => 'bg-red-100 text-red-700'];
                                            $statusNames = ['pending' => 'قيد الانتظار', 'paid' => 'تم الدفع', 'shipped' => 'تم الشحن', 'delivered' => 'تم التوصيل', 'cancelled' => 'ملغي'];
                                        @endphp
                                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
                                            {{ $statusNames[$order->status] ?? $order->status }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-left">
                                        <a href="{{ route('customer.orders.show', $order->id) }}" class="inline-block border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 px-4 py-2 rounded-full text-sm font-bold hover:border-sheinPink hover:text-sheinPink transition">التفاصيل</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
