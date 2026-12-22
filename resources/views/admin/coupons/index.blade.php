@extends('layouts.admin')

@section('title', 'إدارة الكوبونات | لوحة التحكم')

@section('content')
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">كوبونات الخصم</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">أدر الكوبونات المتقدمة: نسب ومبالغ ثابتة وشحن مجاني، مع نطاق منتجات وتصنيفات وحدود استخدام.</p>
        </div>
        @if(auth()->user()->hasPermission('coupons.create'))
            <a href="{{ route('admin.coupons.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sheinPink px-5 py-2.5 font-bold text-white shadow-md transition hover:bg-red-600">
                <i class="fa-solid fa-plus"></i> إضافة كوبون
            </a>
        @endif
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إجمالي الكوبونات</p>
                    <p class="mt-1 text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <i class="fa-solid fa-ticket"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">الكوبونات النشطة الآن</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['active']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">مرات الاستخدام</p>
                    <p class="mt-1 text-2xl font-extrabold text-sky-600 dark:text-sky-400">{{ number_format($stats['usages']) }}</p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">
                    <i class="fa-solid fa-chart-line"></i>
                </span>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-gray-500 dark:text-gray-400">إجمالي الخصومات الممنوحة</p>
                    <p class="mt-1 text-2xl font-extrabold text-sheinPink">{{ number_format($stats['saved'], 0) }} <span class="text-sm">د.ع</span></p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/20">
                    <i class="fa-solid fa-coins"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="mb-5 flex flex-col gap-3 border-b border-gray-100 pb-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">قائمة الكوبونات</h2>
            <form action="{{ route('admin.coupons.index') }}" method="GET" class="flex w-full gap-2 sm:w-auto">
                <input type="text" name="q" value="{{ $search }}" placeholder="ابحث بالكود أو الوصف..."
                       class="w-full rounded-xl bg-sheinLight p-2.5 text-sm outline-none transition focus:ring-2 focus:ring-sheinPink dark:bg-gray-900 sm:w-64">
                <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                    بحث
                </button>
                @if($search !== '')
                    <a href="{{ route('admin.coupons.index') }}" class="inline-flex items-center rounded-xl border border-gray-200 px-3 text-sm font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:text-gray-300">
                        مسح
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-right">
                <thead>
                    <tr class="bg-gray-50 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="rounded-r-xl p-4 font-bold">الكوبون</th>
                        <th class="p-4 font-bold">الخصم</th>
                        <th class="p-4 font-bold">الشروط والنطاق</th>
                        <th class="p-4 font-bold">الاستخدام</th>
                        <th class="p-4 font-bold">الحالة</th>
                        <th class="rounded-l-xl p-4 font-bold">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                    @forelse($coupons as $coupon)
                        <tr class="transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                            <td class="p-4">
                                <p class="font-extrabold tracking-wider text-sheinPink" dir="ltr">{{ $coupon->code }}</p>
                                @if($coupon->description)
                                    <p class="mt-1 max-w-[14rem] truncate text-xs text-gray-500 dark:text-gray-400" title="{{ $coupon->description }}">{{ $coupon->description }}</p>
                                @endif
                            </td>
                            <td class="p-4">
                                <p class="font-bold text-gray-900 dark:text-white">{{ $coupon->type_label }}</p>
                                <p class="text-xs font-bold text-gray-500 dark:text-gray-400">
                                    {{ $coupon->discount_label }}
                                    @if($coupon->discount_type === 'percent' && $coupon->max_discount)
                                        <span class="block">بحد أقصى {{ number_format((float) $coupon->max_discount, 0) }} د.ع</span>
                                    @endif
                                </p>
                            </td>
                            <td class="p-4 text-xs leading-6 text-gray-600 dark:text-gray-300">
                                <span class="block">النطاق: <strong>{{ $coupon->scope_label }}</strong></span>
                                @if((float) $coupon->min_order > 0)
                                    <span class="block">أقل طلب: {{ number_format((float) $coupon->min_order, 0) }} د.ع</span>
                                @endif
                                @if($coupon->starts_at || $coupon->expires_at)
                                    <span class="block">
                                        {{ $coupon->starts_at?->format('Y-m-d') ?? 'الآن' }}
                                        ←
                                        {{ $coupon->expires_at?->format('Y-m-d') ?? 'بلا نهاية' }}
                                    </span>
                                @endif
                                @if($coupon->first_order_only)
                                    <span class="mt-1 inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">الطلب الأول فقط</span>
                                @endif
                            </td>
                            <td class="p-4 text-xs leading-6 text-gray-600 dark:text-gray-300">
                                <span class="block font-bold text-gray-900 dark:text-white">
                                    {{ number_format((int) $coupon->used_count) }}
                                    @if($coupon->usage_limit)
                                        / {{ number_format((int) $coupon->usage_limit) }}
                                    @endif
                                </span>
                                @if($coupon->max_uses_per_user)
                                    <span class="block">لكل عميل: {{ (int) $coupon->max_uses_per_user }}</span>
                                @endif
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $coupon->status_badge_classes }}">
                                    {{ $coupon->status_label }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('admin.coupons.show', $coupon) }}" class="inline-flex items-center gap-1 rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-900/30 dark:text-sky-300" title="سجل الاستخدامات">
                                        <i class="fa-solid fa-list"></i> السجل
                                    </a>
                                    @if(auth()->user()->hasPermission('coupons.edit'))
                                        <a href="{{ route('admin.coupons.edit', $coupon) }}" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200" title="تعديل">
                                            <i class="fa-solid fa-pen"></i> تعديل
                                        </a>
                                        <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $coupon->is_active ? 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-900/30 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-300' }}" title="{{ $coupon->is_active ? 'تعطيل' : 'تفعيل' }}">
                                                <i class="fa-solid {{ $coupon->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                                {{ $coupon->is_active ? 'تعطيل' : 'تفعيل' }}
                                            </button>
                                        </form>
                                    @endif
                                    @if(auth()->user()->hasPermission('coupons.delete'))
                                        <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="inline" data-confirm="سيتم حذف الكوبون نهائياً. متابعة؟">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400" title="حذف">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-10 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa-solid fa-ticket mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                                {{ $search !== '' ? 'لا توجد كوبونات تطابق بحثك.' : 'لا توجد كوبونات حالياً.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $coupons->links() }}
        </div>
    </div>
@endsection
