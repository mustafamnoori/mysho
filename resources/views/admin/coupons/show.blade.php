@extends('layouts.admin')

@section('title', 'سجل استخدامات الكوبون | لوحة التحكم')

@section('content')
    <div class="mx-auto max-w-5xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.coupons.index') }}" class="mb-2 inline-flex items-center text-sm font-bold text-gray-500 transition hover:text-sheinPink">
                    <i class="fa-solid fa-arrow-right ml-1"></i> العودة للكوبونات
                </a>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">
                    الكوبون <span class="text-sheinPink" dir="ltr">{{ $coupon->code }}</span>
                </h1>
                @if($coupon->description)
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $coupon->description }}</p>
                @endif
            </div>
            @if(auth()->user()->hasPermission('coupons.edit'))
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="inline-flex items-center gap-2 rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                        <i class="fa-solid fa-pen"></i> تعديل الكوبون
                    </a>
                    <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition {{ $coupon->is_active ? 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-900/30 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-300' }}">
                            <i class="fa-solid {{ $coupon->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                            {{ $coupon->is_active ? 'تعطيل' : 'تفعيل' }}
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <h2 class="mb-4 text-lg font-bold text-gray-900 dark:text-white">تفاصيل الكوبون</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">الحالة</dt>
                        <dd><span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold {{ $coupon->status_badge_classes }}">{{ $coupon->status_label }}</span></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">نوع الخصم</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ $coupon->type_label }} — {{ $coupon->discount_label }}</dd>
                    </div>
                    @if($coupon->discount_type === 'percent' && $coupon->max_discount)
                        <div class="flex justify-between gap-3">
                            <dt class="text-gray-500 dark:text-gray-400">الحد الأقصى للخصم</dt>
                            <dd class="font-bold text-gray-800 dark:text-gray-200">{{ number_format((float) $coupon->max_discount, 0) }} د.ع</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">الحد الأدنى للطلب</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ number_format((float) $coupon->min_order, 0) }} د.ع</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">فترة الصلاحية</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">
                            {{ $coupon->starts_at?->format('Y-m-d') ?? 'الآن' }} ← {{ $coupon->expires_at?->format('Y-m-d') ?? 'بلا نهاية' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">حد الاستخدام الإجمالي</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ $coupon->usage_limit ? number_format((int) $coupon->usage_limit) : 'بلا حد' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">حد الاستخدام لكل عميل</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ $coupon->max_uses_per_user ? number_format((int) $coupon->max_uses_per_user) : 'بلا حد' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">الطلب الأول فقط</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ $coupon->first_order_only ? 'نعم' : 'لا' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <h2 class="mb-4 text-lg font-bold text-gray-900 dark:text-white">النطاق والاستخدام</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">نطاق التطبيق</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ $coupon->scope_label }}</dd>
                    </div>
                    @if($coupon->apply_to === 'products' && $coupon->products->isNotEmpty())
                        <div>
                            <dt class="mb-2 text-gray-500 dark:text-gray-400">المنتجات المؤهلة</dt>
                            <dd class="flex flex-wrap gap-1.5">
                                @foreach($coupon->products as $product)
                                    <span class="rounded-full bg-sheinLight px-2.5 py-1 text-xs font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $product->name }}</span>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    @if($coupon->apply_to === 'categories' && $coupon->categories->isNotEmpty())
                        <div>
                            <dt class="mb-2 text-gray-500 dark:text-gray-400">التصنيفات المؤهلة</dt>
                            <dd class="flex flex-wrap gap-1.5">
                                @foreach($coupon->categories as $category)
                                    <span class="rounded-full bg-sheinLight px-2.5 py-1 text-xs font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $category->name }}</span>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">عدد مرات الاستخدام</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ number_format((int) $coupon->used_count) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">إجمالي الخصومات الممنوحة</dt>
                        <dd class="font-bold text-sheinPink">
                            {{ number_format((float) $coupon->usages->sum(fn ($u) => (float) $u->discount_amount + (float) $u->shipping_discount), 0) }} د.ع
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h2 class="mb-5 border-b border-gray-100 pb-4 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">سجل الاستخدامات</h2>

            @if($coupon->usages->isEmpty())
                <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                    <i class="fa-solid fa-clock-rotate-left mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                    لم يُستخدم هذا الكوبون في أي طلب بعد.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-right text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-gray-600 dark:bg-gray-900/50 dark:text-gray-400">
                                <th class="rounded-r-xl p-3 font-bold">الطلب</th>
                                <th class="p-3 font-bold">العميل</th>
                                <th class="p-3 font-bold">خصم المنتجات</th>
                                <th class="p-3 font-bold">خصم الشحن</th>
                                <th class="rounded-l-xl p-3 font-bold">التاريخ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($coupon->usages as $usage)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                                    <td class="p-3 font-bold text-gray-900 dark:text-white">
                                        @if($usage->order)
                                            <a href="{{ route('admin.orders.show', $usage->order) }}" class="text-sheinPink hover:underline" dir="ltr">{{ $usage->order->order_number }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="p-3 text-gray-700 dark:text-gray-300">
                                        {{ $usage->user?->name ?? 'غير متوفر' }}
                                        @if($usage->user?->email)
                                            <span class="block text-xs text-gray-400" dir="ltr">{{ $usage->user->email }}</span>
                                        @endif
                                    </td>
                                    <td class="p-3 font-bold text-green-600 dark:text-green-400">{{ number_format((float) $usage->discount_amount, 0) }} د.ع</td>
                                    <td class="p-3 font-bold text-green-600 dark:text-green-400">{{ number_format((float) $usage->shipping_discount, 0) }} د.ع</td>
                                    <td class="p-3 text-xs text-gray-500 dark:text-gray-400">{{ $usage->created_at?->format('Y-m-d h:i A') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
