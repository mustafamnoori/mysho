@extends('layouts.admin')

@section('title', 'التقارير والتصدير | لوحة التحكم')

@section('content')
    @php
        $canExportReports = auth()->user()->hasPermission('reports.export');
    @endphp
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">التقارير والتصدير</h1>
        <p class="text-gray-500 dark:text-gray-400 mt-2">صدّر تقارير الطلبات والمنتجات إلى ملفات Excel (xlsx) أو PDF عربية جاهزة للطباعة.</p>
    </div>

    @if(! $canExportReports)
        <div class="mb-6 rounded-2xl border border-amber-100 bg-amber-50/70 p-4 text-sm font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
            <i class="fa-solid fa-lock ml-1"></i> يمكنك الاطلاع على ملخص التقارير، لكن تصدير الملفات يتطلب صلاحية «تصدير التقارير».
        </div>
    @endif

    <!-- بطاقات الملخص -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="modern-admin-card p-5 flex items-center justify-between">
            <div>
                <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">إجمالي الطلبات</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($orderStats['total']) }}</h3>
                @if($orderStats['unread'] > 0)
                    <p class="mt-1 text-xs font-bold text-red-500">{{ number_format($orderStats['unread']) }} غير مقروء</p>
                @endif
            </div>
            <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-shopping-bag"></i>
            </div>
        </div>

        <div class="modern-admin-card p-5 flex items-center justify-between">
            <div>
                <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">الإيرادات (غير الملغاة)</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($orderStats['revenue'], 0) }} <span class="text-sm font-bold text-gray-500 dark:text-gray-400">د.ع</span></h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">متوسط الطلب: {{ number_format($orderStats['average'], 0) }} د.ع</p>
            </div>
            <div class="w-12 h-12 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>

        <div class="modern-admin-card p-5 flex items-center justify-between">
            <div>
                <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">المنتجات</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($productStats['total']) }}</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format($productStats['stock_units']) }} وحدة بالمخزون</p>
            </div>
            <div class="w-12 h-12 bg-sky-50 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-box-open"></i>
            </div>
        </div>

        <div class="modern-admin-card p-5 flex items-center justify-between">
            <div>
                <p class="text-gray-500 dark:text-gray-400 text-sm font-bold mb-1">مخزون منخفض</p>
                <h3 class="text-2xl font-extrabold {{ $productStats['low_stock'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">{{ number_format($productStats['low_stock']) }}</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">حدّ التنبيه: {{ $productStats['threshold'] }} — نفد منه {{ $productStats['out_of_stock'] }}</p>
            </div>
            <div class="w-12 h-12 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <!-- تقرير الطلبات -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 dark:border-gray-700 pb-4 mb-5">
                <div>
                    <h2 class="text-xl font-extrabold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-sheinPink/10 text-sheinPink flex items-center justify-center"><i class="fa-solid fa-file-invoice"></i></span>
                        تقرير الطلبات
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">رقم الطلب، العميل، الحالة، عدد الأصناف، المجاميع والخصم والكوبون ونقاط الولاء.</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 mb-5">
                @foreach($statusLabels as $key => $label)
                    <span class="rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-1 text-xs font-bold text-gray-600 dark:text-gray-300">
                        {{ $label }}: {{ number_format($orderStats['by_status'][$key] ?? 0) }}
                    </span>
                @endforeach
            </div>

            @if($canExportReports)
            <form action="{{ route('admin.reports.orders.export', 'xlsx') }}" method="GET" class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="report-status" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">حالة الطلب</label>
                        <select id="report-status" name="status"
                                class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
                            <option value="">كل الحالات</option>
                            @foreach($statusLabels as $key => $label)
                                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="report-q" class="mb-1.5 block text-xs font-bold text-gray-600 dark:text-gray-400">بحث (رقم الطلب / العميل)</label>
                        <input id="report-q" type="search" name="q" value="{{ request('q') }}" placeholder="اتركه فارغاً لتصدير الكل..."
                               class="w-full rounded-xl border-gray-300 bg-sheinLight text-sm focus:border-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-900">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm font-bold text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="checkbox" name="unread" value="1" @checked(request()->boolean('unread'))
                           class="rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600">
                    الطلبات غير المقروءة فقط
                </label>

                <div class="flex flex-wrap gap-2 pt-1">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                        <i class="fa-solid fa-file-excel"></i> تصدير Excel
                    </button>
                    <button type="submit" formaction="{{ route('admin.reports.orders.export', 'pdf') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                        <i class="fa-solid fa-file-pdf"></i> تصدير PDF
                    </button>
                </div>
            </form>
            @endif
        </div>

        <!-- تقرير المنتجات -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 dark:border-gray-700 pb-4 mb-5">
                <div>
                    <h2 class="text-xl font-extrabold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400 flex items-center justify-center"><i class="fa-solid fa-boxes-stacked"></i></span>
                        تقرير المنتجات
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">الاسم، التصنيف، الأسعار (الأساسي/الخصم/العرض المحدود/النهائي)، المخزون، المتغيرات والتقييم.</p>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-3 mb-5 text-sm">
                <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                    <dt class="text-gray-500 dark:text-gray-400 text-xs font-bold">عدد المنتجات</dt>
                    <dd class="text-lg font-extrabold text-gray-900 dark:text-white mt-1">{{ number_format($productStats['total']) }}</dd>
                </div>
                <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                    <dt class="text-gray-500 dark:text-gray-400 text-xs font-bold">وحدات المخزون</dt>
                    <dd class="text-lg font-extrabold text-gray-900 dark:text-white mt-1">{{ number_format($productStats['stock_units']) }}</dd>
                </div>
                <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                    <dt class="text-gray-500 dark:text-gray-400 text-xs font-bold">منتجات مميزة</dt>
                    <dd class="text-lg font-extrabold text-gray-900 dark:text-white mt-1">{{ number_format($productStats['featured']) }}</dd>
                </div>
                <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                    <dt class="text-gray-500 dark:text-gray-400 text-xs font-bold">مخزون منخفض / نافد</dt>
                    <dd class="text-lg font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ number_format($productStats['low_stock']) }} / {{ number_format($productStats['out_of_stock']) }}</dd>
                </div>
            </dl>

            @if($canExportReports)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.products.export', 'xlsx') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                    <i class="fa-solid fa-file-excel"></i> تصدير Excel
                </a>
                <a href="{{ route('admin.reports.products.export', 'pdf') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                    <i class="fa-solid fa-file-pdf"></i> تصدير PDF
                </a>
            </div>
            @endif
        </div>
    </div>
@endsection
