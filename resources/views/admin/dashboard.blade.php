@extends('layouts.admin')

@section('title', 'الإحصائيات | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">مرحباً بك مجدداً 👋</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-2">إليك نظرة سريعة على أداء متجرك اليوم.</p>
        </div>
        @if($canManageProducts)
            <a href="{{ route('admin.products.create') }}" class="bg-sheinPink hover:bg-red-600 text-white px-6 py-3 rounded-xl font-bold transition-all duration-300 hover:-translate-y-0.5 shadow-lg shadow-red-500/20 flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> إضافة منتج سريع
            </a>
        @endif
    </div>

    <!-- تنبيه المنتجات منخفضة المخزون -->
    @if($canViewProducts && $lowStockProducts->isNotEmpty())
        <div id="low-stock" data-low-stock-alert class="mb-8 rounded-2xl border border-amber-200 dark:border-amber-900/40 bg-amber-50 dark:bg-amber-900/10 p-5 md:p-6 scroll-mt-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-3">
                    <span class="w-11 h-11 rounded-xl bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl flex-shrink-0">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                    <div>
                        <h2 class="text-lg font-extrabold text-amber-900 dark:text-amber-300">تنبيه: منتجات منخفضة المخزون</h2>
                        <p class="text-sm text-amber-800/80 dark:text-amber-400/80">
                            {{ $lowStockCount }} {{ $lowStockCount === 1 ? 'منتج' : 'منتجات' }} كميته {{ $lowStockThreshold }} قطع أو أقل. يُنصح بإعادة التعبئة.
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-amber-800 dark:text-amber-300 hover:text-sheinPink transition">
                    إدارة المنتجات <i class="fa-solid fa-arrow-left"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($lowStockProducts as $product)
                    <a href="{{ $canEditProducts ? route('admin.products.edit', $product) : route('admin.products.index') }}" class="group bg-white/80 dark:bg-gray-800/70 border border-amber-100 dark:border-amber-900/30 rounded-xl p-4 flex items-center justify-between gap-3 hover:border-amber-300 dark:hover:border-amber-700 transition">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-gray-900 dark:text-white truncate">{{ $product->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ number_format($product->price, 0) }} د.ع</p>
                        </div>
                        <span class="flex-shrink-0 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-extrabold {{ (int) $product->stock === 0 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ (int) $product->stock === 0 ? 'bg-red-500' : 'bg-amber-500' }}"></span>
                            {{ (int) $product->stock === 0 ? 'نفدت الكمية' : 'متبقي ' . (int) $product->stock }}
                        </span>
                    </a>
                @endforeach
            </div>

            @if($lowStockCount > $lowStockProducts->count())
                <p class="mt-4 text-xs font-bold text-amber-800 dark:text-amber-400">
                    يتم عرض أول {{ $lowStockProducts->count() }} منتجات فقط من أصل {{ $lowStockCount }}.
                </p>
            @endif
        </div>
    @endif

    <!-- بطاقات الإحصائيات -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        @if($canViewOrders)
        <!-- المبيعات -->
        <div class="modern-admin-card p-6 relative overflow-hidden group transition-all duration-300 hover:-translate-y-1">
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
        <div class="modern-admin-card p-6 relative overflow-hidden group transition-all duration-300 hover:-translate-y-1">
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

        @endif

        @if($canViewProducts)
        <!-- المنتجات -->
        <div class="modern-admin-card p-6 relative overflow-hidden group transition-all duration-300 hover:-translate-y-1">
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

        @endif

        @if($canViewOrders)
        <!-- العملاء -->
        <div class="modern-admin-card p-6 relative overflow-hidden group transition-all duration-300 hover:-translate-y-1">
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
        @endif
    </div>

    @if(! $canViewOrders && ! $canViewProducts)
        <div class="modern-admin-card p-8 text-center">
            <i class="fa-solid fa-hand-sparkles mb-4 block text-4xl text-sheinPink"></i>
            <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">مرحباً بك في لوحة التحكم</h2>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">استخدم القائمة الجانبية للوصول إلى الأقسام المتاحة ضمن صلاحياتك.</p>
        </div>
    @endif

    @if($canViewOrders)
    <!-- أحدث الطلبات -->
    <div class="modern-admin-card p-6">
        <div class="flex flex-wrap justify-between items-center gap-3 mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">أحدث الطلبات</h2>
                @if($unreadOrdersCount > 0)
                    <span data-unread-orders-summary class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-extrabold text-red-600 dark:bg-red-900/20 dark:text-red-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                        {{ $unreadOrdersCount }} طلب غير مقروء
                    </span>
                @endif
            </div>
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
                            <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition {{ $order->is_unread ? 'bg-red-50/50 dark:bg-red-900/10' : '' }}" @if($order->is_unread) data-unread-order @endif>
                                <td class="p-4 font-bold text-sheinPink">
                                    <span class="inline-flex items-center gap-2">
                                        @if($order->is_unread)
                                            <span class="h-2 w-2 rounded-full bg-red-500 ring-4 ring-red-100 dark:ring-red-900/30" title="طلب جديد غير مقروء"></span>
                                        @endif
                                        <a href="{{ route('admin.orders.show', $order->id) }}">{{ $order->order_number }}</a>
                                        @if($order->is_unread)
                                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-extrabold text-red-600 dark:bg-red-900/40 dark:text-red-300">جديد</span>
                                        @endif
                                    </span>
                                </td>
                                <td class="p-4 font-semibold text-gray-800 dark:text-gray-200">{{ $order->user ? $order->user->name : 'زائر' }}</td>
                                <td class="p-4 font-bold text-gray-900 dark:text-white">{{ number_format($order->total, 0) }} د.ع</td>
                                <td class="p-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->status_badge_classes }}">{{ $order->status_label }}</span>
                                </td>
                                <td class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ $order->created_at->format('Y-m-d') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @endif
@endsection