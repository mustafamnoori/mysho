@extends('layouts.store')

@section('title', 'تتبع الطلب | متجري')

@section('content')
    <div class="container mx-auto max-w-4xl px-4 py-12">
        <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center text-sm font-bold text-gray-500 hover:text-sheinPink mb-6 transition">
            <i class="fa-solid fa-arrow-right ml-2"></i> العودة لطلباتي
        </a>

        <div class="mb-8 flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark md:flex-row md:items-center md:justify-between md:p-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-gray-400">تتبع الطلب</p>
                <h1 class="mt-1 text-2xl font-extrabold text-gray-900 dark:text-white">
                    <span class="text-sheinPink">{{ $order->order_number }}</span>
                </h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">تم الطلب في: {{ $order->created_at->format('Y-m-d h:i A') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-full px-4 py-2 text-sm font-bold {{ $order->status_badge_classes }}">
                    {{ $order->status_label }}
                </span>
                <a href="{{ route('customer.orders.show', $order->id) }}" class="rounded-full border border-gray-200 px-4 py-2 text-xs font-bold text-gray-700 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-600 dark:text-gray-300">
                    تفاصيل الطلب
                </a>
            </div>
        </div>

        <div class="mb-8 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark md:p-8">
            <x-order-timeline :order="$order" />
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <h2 class="mb-4 flex items-center gap-2 text-base font-bold text-gray-900 dark:text-white">
                    <i class="fa-solid fa-location-dot text-sheinPink"></i> وجهة الشحنة
                </h2>
                <div class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                    <p><strong class="text-gray-900 dark:text-gray-200">المستلم:</strong> {{ $order->shipping_address['name'] ?? '—' }}</p>
                    <p><strong class="text-gray-900 dark:text-gray-200">المدينة:</strong> {{ $order->shipping_address['city'] ?? '—' }}</p>
                    <p><strong class="text-gray-900 dark:text-gray-200">العنوان:</strong> {{ $order->shipping_address['address'] ?? '—' }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark">
                <h2 class="mb-4 flex items-center gap-2 text-base font-bold text-gray-900 dark:text-white">
                    <i class="fa-solid fa-box text-sheinPink"></i> ملخص الطلب
                </h2>
                <div class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                    <p><strong class="text-gray-900 dark:text-gray-200">عدد المنتجات:</strong> {{ $order->items->sum('quantity') }}</p>
                    <p><strong class="text-gray-900 dark:text-gray-200">طريقة الدفع:</strong> {{ $order->payment_method }}</p>
                    <p><strong class="text-gray-900 dark:text-gray-200">الإجمالي:</strong> <span class="text-lg font-extrabold text-sheinPink">{{ number_format($order->total, 0) }} د.ع</span></p>
                </div>

                <a href="{{ route('orders.invoice', $order->id) }}" target="_blank" class="mt-5 inline-flex items-center gap-2 rounded-full bg-gray-900 px-4 py-2 text-xs font-bold text-white transition hover:opacity-90 dark:bg-gray-700">
                    <i class="fa-solid fa-file-pdf"></i> عرض الفاتورة
                </a>
            </div>
        </div>
    </div>
@endsection
