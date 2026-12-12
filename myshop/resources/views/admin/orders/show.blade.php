@extends('layouts.admin')

@section('title', 'تفاصيل الطلب | لوحة التحكم')

@section('content')
    <div class="max-w-4xl mx-auto">
        <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center text-sm font-bold text-gray-500 hover:text-sheinPink mb-6 transition">
            <i class="fa-solid fa-arrow-right ml-2"></i> العودة للطلبات
        </a>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8 mb-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-gray-100 dark:border-gray-700 pb-6 mb-6">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">الطلب: <span class="text-sheinPink">{{ $order->order_number }}</span></h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">التاريخ: {{ $order->created_at->format('Y-m-d h:i A') }}</p>
                </div>
                
                <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="flex gap-2 w-full md:w-auto">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="bg-sheinLight dark:bg-gray-900 border-none rounded-xl p-3 focus:ring-2 focus:ring-sheinPink outline-none transition font-bold text-sm flex-grow md:flex-grow-0">
                        <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>قيد الانتظار</option>
                        <option value="paid" {{ $order->status == 'paid' ? 'selected' : '' }}>تم الدفع</option>
                        <option value="shipped" {{ $order->status == 'shipped' ? 'selected' : '' }}>تم الشحن</option>
                        <option value="delivered" {{ $order->status == 'delivered' ? 'selected' : '' }}>تم التوصيل</option>
                        <option value="cancelled" {{ $order->status == 'cancelled' ? 'selected' : '' }}>ملغي</option>
                    </select>
                    <button type="submit" class="bg-sheinPink text-white px-5 py-3 rounded-xl font-bold hover:bg-red-600 transition shadow-md">تحديث</button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-sheinLight dark:bg-gray-900/50 p-5 rounded-xl border border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3"><i class="fa-solid fa-location-dot text-sheinPink ml-2"></i> بيانات الشحن</h2>
                    <p class="mb-1 text-sm"><span class="text-gray-500">الاسم:</span> <strong>{{ $order->shipping_address['name'] }}</strong></p>
                    <p class="mb-1 text-sm"><span class="text-gray-500">الهاتف:</span> {{ $order->shipping_address['phone'] }}</p>
                    <p class="mb-1 text-sm"><span class="text-gray-500">المدينة:</span> {{ $order->shipping_address['city'] }}</p>
                    <p class="text-sm"><span class="text-gray-500">العنوان:</span> {{ $order->shipping_address['address'] }}</p>
                </div>

                <div class="bg-sheinLight dark:bg-gray-900/50 p-5 rounded-xl border border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3"><i class="fa-solid fa-credit-card text-sheinPink ml-2"></i> بيانات الدفع</h2>
                    <p class="mb-1 text-sm"><span class="text-gray-500">طريقة الدفع:</span> {{ $order->payment_method }}</p>
                    <p class="mb-1 text-sm"><span class="text-gray-500">الإجمالي:</span> <strong class="text-sheinPink text-lg">{{ number_format($order->total, 0) }} د.ع</strong></p>
                    <p class="text-sm"><span class="text-gray-500">العميل:</span> {{ $order->user ? $order->user->email : 'غير مسجل' }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 md:p-8">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6">المنتجات المطلوبة</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-right">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                            <th class="p-3 font-bold rounded-r-xl">المنتج</th>
                            <th class="p-3 font-bold">السعر</th>
                            <th class="p-3 font-bold">الكمية</th>
                            <th class="p-3 font-bold rounded-l-xl">المجموع</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="p-3 font-bold text-gray-800 dark:text-gray-200">{{ $item->product ? $item->product->name : 'منتج محذوف' }}</td>
                                <td class="p-3 text-sm text-gray-600 dark:text-gray-400">{{ number_format($item->price, 0) }} د.ع</td>
                                <td class="p-3 font-bold text-gray-800 dark:text-gray-200">{{ $item->quantity }}</td>
                                <td class="p-3 font-bold text-sheinPink">{{ number_format($item->price * $item->quantity, 0) }} د.ع</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection