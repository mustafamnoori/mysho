@extends('layouts.admin')

@section('title', 'الإحصائيات | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">مرحباً بك مجدداً 👋</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-2">إليك نظرة سريعة على أداء متجرك اليوم.</p>
        </div>
        <a href="{{ route('admin.products.create') }}" class="bg-sheinPink hover:bg-red-600 text-white px-6 py-2.5 rounded-xl font-bold transition shadow-md flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> إضافة منتج سريع
        </a>
    </div>

    <!-- بطاقات الإحصائيات -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- المبيعات -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-6 border border-gray-100 dark:border-gray-700 relative overflow-hidden group">
            <div class="absolute top-0 right-0 w-24 h-24 bg-green-50 dark:bg-green-900/20 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
            <div class="flex justify-between items-center relative z-10">
                <div>
                    <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">إجمالي المبيعات</p>
                    <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($totalSales, 0) }} <span class="text-sm">د.ع</span></h3>
                </div>
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-xl flex items-center justify-center text-2xl shadow-sm">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>
        </div>

        <!-- الطلبات -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-6 border border-gray-100 dark:border-gray-700 relative overflow-hidden group">
            <div class="absolute top-0 right-0 w-24 h-24 bg-blue-50 dark:bg-blue-900/20 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
            <div class="flex justify-between items-center relative z-10">
                <div>
                    <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">إجمالي الطلبات</p>
                    <h3 class="text-3xl font-extrabold text-gray-900 dark:text-white">{{ $totalOrders }}</h3>
                </div>
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center text-2xl shadow-sm">
                    <i class="fa-solid fa-shopping-bag"></i>
                </div>
            </div>
        </div>

        <!-- المنتجات -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-6 border border-gray-100 dark:border-gray-700 relative overflow-hidden group">
            <div class="absolute top-0 right-0 w-24 h-24 bg-yellow-50 dark:bg-yellow-900/20 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
            <div class="flex justify-between items-center relative z-10">
                <div>
                    <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">عدد المنتجات</p>
                    <h3 class="text-3xl font-extrabold text-gray-900 dark:text-white">{{ $totalProducts }}</h3>
                </div>
                <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 rounded-xl flex items-center justify-center text-2xl shadow-sm">
                    <i class="fa-solid fa-box-open"></i>
                </div>
            </div>
        </div>

        <!-- العملاء -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-6 border border-gray-100 dark:border-gray-700 relative overflow-hidden group">
            <div class="absolute top-0 right-0 w-24 h-24 bg-purple-50 dark:bg-purple-900/20 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
            <div class="flex justify-between items-center relative z-10">
                <div>
                    <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">العملاء المسجلين</p>
                    <h3 class="text-3xl font-extrabold text-gray-900 dark:text-white">{{ $totalCustomers }}</h3>
                </div>
                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-xl flex items-center justify-center text-2xl shadow-sm">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- أحدث الطلبات -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">أحدث الطلبات</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-sm font-bold text-sheinPink hover:underline">عرض كل الطلبات <i class="fa-solid fa-arrow-left mr-1"></i></a>
        </div>
        
        @if($recentOrders->isEmpty())
            <div class="text-center py-10">
                <i class="fa-solid fa-inbox text-5xl text-gray-300 dark:text-gray-600 mb-4"></i>
                <p class="text-gray-500 dark:text-gray-400">لا توجد طلبات حتى الآن.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-400 text-sm">
                            <th class="p-4 font-bold rounded-r-xl">رقم الطلب</th>
                            <th class="p-4 font-bold">العميل</th>
                            <th class="p-4 font-bold">الإجمالي</th>
                            <th class="p-4 font-bold">الحالة</th>
                            <th class="p-4 font-bold rounded-l-xl">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentOrders as $order)
                            <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                                <td class="p-4 font-bold text-sheinPink">
                                    <a href="{{ route('admin.orders.show', $order->id) }}">{{ $order->order_number }}</a>
                                </td>
                                <td class="p-4 font-semibold text-gray-800 dark:text-gray-200">{{ $order->user ? $order->user->name : 'زائر' }}</td>
                                <td class="p-4 font-bold text-gray-900 dark:text-white">{{ number_format($order->total, 0) }} د.ع</td>
                                <td class="p-4">
                                    @php
                                        $statusColors = [
                                            'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400', 
                                            'paid' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400', 
                                            'shipped' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400', 
                                            'delivered' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400', 
                                            'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'
                                        ];
                                        $statusNames = [
                                            'pending' => 'قيد الانتظار', 
                                            'paid' => 'تم الدفع', 
                                            'shipped' => 'تم الشحن', 
                                            'delivered' => 'تم التوصيل', 
                                            'cancelled' => 'ملغي'
                                        ];
                                    @endphp
                                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusColors[$order->status] ?? 'bg-gray-100' }}">{{ $statusNames[$order->status] ?? $order->status }}</span>
                                </td>
                                <td class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ $order->created_at->format('Y-m-d') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection