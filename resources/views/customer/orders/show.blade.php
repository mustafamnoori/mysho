@extends('layouts.store')

@section('title', 'تفاصيل الطلب | متجري')

@section('content')
    <div class="container mx-auto px-4 py-12 max-w-4xl">
        <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center text-sm font-bold text-gray-500 hover:text-sheinPink mb-6 transition">
            <i class="fa-solid fa-arrow-right ml-2"></i> العودة لطلباتي
        </a>

        <div class="mb-8 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark md:p-8">
            <div class="mb-6 flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    <i class="fa-solid fa-truck-fast ml-2 text-sheinPink"></i> تتبع الطلب
                </h2>
                <a href="{{ route('customer.orders.track', $order->id) }}" class="text-sm font-bold text-sheinPink hover:underline">تفاصيل التتبع</a>
            </div>

            <x-order-timeline :order="$order" :show-log="false" />
        </div>

        <div class="bg-white dark:bg-sheinDark rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden mb-8">
            <div class="p-6 md:p-8 border-b border-gray-100 dark:border-gray-800 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white mb-1">
                        الطلب <span class="text-sheinPink">{{ $order->order_number }}</span>
                    </h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">تم الطلب في: {{ $order->created_at->format('Y-m-d h:i A') }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('orders.invoice', $order->id) }}" target="_blank" class="bg-gray-900 dark:bg-gray-700 text-white px-4 py-2 rounded-full text-xs font-bold hover:opacity-90 transition">
                        <i class="fa-solid fa-file-pdf ml-1"></i> تحميل الفاتورة
                    </a>

                    <span class="px-4 py-2 rounded-full text-sm font-bold {{ $order->status_badge_classes }}">
                        {{ $order->status_label }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-100 dark:divide-gray-800 border-b border-gray-100 dark:border-gray-800">
                <div class="p-6 md:p-8">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-location-dot text-sheinPink"></i> عنوان الشحن
                    </h2>
                    <div class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                        <p><strong class="text-gray-900 dark:text-gray-200">الاسم:</strong> {{ $order->shipping_address['name'] ?? '—' }}</p>
                        <p><strong class="text-gray-900 dark:text-gray-200">الهاتف:</strong> {{ $order->shipping_address['phone'] ?? '—' }}</p>
                        <p><strong class="text-gray-900 dark:text-gray-200">المدينة:</strong> {{ $order->shipping_address['city'] ?? '—' }}</p>
                        <p><strong class="text-gray-900 dark:text-gray-200">العنوان:</strong> {{ $order->shipping_address['address'] ?? '—' }}</p>
                    </div>
                </div>
                <div class="p-6 md:p-8">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-credit-card text-sheinPink"></i> تفاصيل الدفع
                    </h2>
                    <div class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                        <p><strong class="text-gray-900 dark:text-gray-200">طريقة الدفع:</strong> {{ $order->payment_method }}</p>
                        <p><strong class="text-gray-900 dark:text-gray-200">تكلفة التوصيل:</strong> {{ number_format($order->shipping_cost ?? 0, 0) }} د.ع</p>
                        @if((float) $order->points_discount > 0)
                            <p><strong class="text-gray-900 dark:text-gray-200">خصم نقاط الولاء:</strong> <span class="font-bold text-emerald-600 dark:text-emerald-400">- {{ number_format((float) $order->points_discount, 0) }} د.ع</span> ({{ number_format((int) $order->points_redeemed) }} نقطة)</p>
                        @endif
                        @if((int) $order->points_earned > 0)
                            <p><strong class="text-gray-900 dark:text-gray-200">النقاط المكتسبة:</strong> <span class="font-bold text-amber-600 dark:text-amber-400">+ {{ number_format((int) $order->points_earned) }} نقطة</span></p>
                        @endif
                        <p><strong class="text-gray-900 dark:text-gray-200">الإجمالي:</strong> <span class="text-sheinPink font-extrabold text-lg">{{ number_format($order->total, 0) }} د.ع</span></p>
                    </div>
                </div>
            </div>

            <div class="p-6 md:p-8">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-6">المنتجات المطلوبة</h2>
                <div class="space-y-6">
                    @foreach($order->items as $item)
                        <div class="flex items-center gap-4">
                            <div class="w-20 h-24 bg-gray-100 dark:bg-gray-800 rounded-lg overflow-hidden flex-shrink-0 border border-gray-100 dark:border-gray-700">
                                @if($item->product && $item->product->images && isset($item->product->images[0]))
                                    <img src="{{ asset('storage/' . $item->product->images[0]) }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-gray-400"></i></div>
                                @endif
                            </div>
                            <div class="flex-grow">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $item->product ? $item->product->name : 'منتج محذوف' }}</h3>
                                @if($item->variant_label)
                                    <p class="mt-1 text-xs font-bold text-sheinPink">{{ $item->variant_label }}</p>
                                @endif
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">السعر: {{ number_format($item->price, 0) }} د.ع | الكمية: {{ $item->quantity }}</p>
                            </div>
                            <div class="font-extrabold text-gray-900 dark:text-white">
                                {{ number_format($item->price * $item->quantity, 0) }} د.ع
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
