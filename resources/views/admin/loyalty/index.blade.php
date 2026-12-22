@extends('layouts.admin')

@section('title', 'نقاط الولاء | لوحة التحكم')

@section('content')
    @php
        $canManageLoyaltySettings = auth()->user()->hasPermission('loyalty.settings');
        $canAdjustPoints = auth()->user()->hasPermission('loyalty.points');
    @endphp
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">نظام النقاط والولاء</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">اضبط قواعد كسب النقاط واستبدالها، وتابع أرصدة العملاء وسجل حركات النقاط.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if($canManageLoyaltySettings)
                <form action="{{ route('admin.loyalty.toggle') }}" method="POST" class="inline-flex">
                    @csrf
                    @method('PATCH')
                    <button type="submit" role="switch" aria-checked="{{ $setting->enabled() ? 'true' : 'false' }}"
                            title="{{ $setting->enabled() ? 'اضغط لإيقاف نظام نقاط الولاء مؤقتاً' : 'اضغط لتفعيل نظام نقاط الولاء' }}"
                            class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold transition {{ $setting->enabled() ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900/40 dark:bg-emerald-900/30 dark:text-emerald-400' : 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-900/40 dark:bg-red-900/30 dark:text-red-400' }}">
                        <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors {{ $setting->enabled() ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600' }}">
                            <span class="h-4 w-4 rounded-full bg-white shadow transition-transform {{ $setting->enabled() ? '-translate-x-5' : 'translate-x-0' }}"></span>
                        </span>
                        <i class="fa-solid {{ $setting->enabled() ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                        {{ $setting->enabled() ? 'نظام النقاط مفعّل' : 'نظام النقاط متوقف' }}
                    </button>
                </form>
                @if($setting->exists)
                    <form action="{{ route('admin.loyalty.settings.reset') }}" method="POST" data-confirm="سيتم حذف الإعدادات المخصصة وإعادة القواعد الافتراضية. هل أنت متأكد؟">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-600 transition hover:border-red-300 hover:text-red-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            <i class="fa-solid fa-rotate-right ml-1"></i> استعادة الافتراضي
                        </button>
                    </form>
                @endif
            @else
                <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold {{ $setting->enabled() ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/40 dark:bg-emerald-900/30 dark:text-emerald-400' : 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/40 dark:bg-red-900/30 dark:text-red-400' }}">
                    <i class="fa-solid {{ $setting->enabled() ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                    {{ $setting->enabled() ? 'نظام النقاط مفعّل' : 'نظام النقاط متوقف' }}
                </span>
            @endif
        </div>
    </div>

    <!-- بطاقات الملخص -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">إجمالي النقاط في محافظ العملاء</p>
                <h3 class="text-2xl font-extrabold text-amber-600 dark:text-amber-400">{{ number_format($stats['points_in_wallets']) }}</h3>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-xl text-amber-600 dark:bg-amber-900/30 dark:text-amber-400">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">عملاء لديهم نقاط</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['customers_with_points']) }}</h3>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-xl text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">صافي النقاط المكتسبة</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['total_earned']) }}</h3>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                <i class="fa-solid fa-plus"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">صافي النقاط المستبدلة</p>
                <h3 class="text-2xl font-extrabold text-sheinPink">{{ number_format($stats['total_redeemed']) }}</h3>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-pink-50 text-xl text-sheinPink dark:bg-pink-900/30">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        <!-- إعدادات النظام -->
        <div class="xl:col-span-2">
            <div class="modern-admin-card p-6">
                <h2 class="mb-1 flex items-center gap-2 text-xl font-extrabold text-gray-900 dark:text-white">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400"><i class="fa-solid fa-sliders"></i></span>
                    قواعد الولاء
                </h2>
                <p class="mb-5 mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
                    تُحسب النقاط المكتسبة على قيمة المنتجات بعد خصم الكوبون والنقاط (بدون الشحن). كل 1,000 د.ع مؤهلة تمنح عدد النقاط المحدد أدناه.
                </p>

                @if(! $canManageLoyaltySettings)
                    <div class="rounded-xl border border-amber-100 bg-amber-50/70 p-4 text-xs font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                        <i class="fa-solid fa-lock ml-1"></i> لا تملك صلاحية تعديل إعدادات برنامج الولاء، يمكنك الاطلاع على القواعد فقط.
                    </div>
                @endif
                <form action="{{ route('admin.loyalty.settings.update') }}" method="POST" class="space-y-5" @if(! $canManageLoyaltySettings) inert @endif>
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="is_enabled" value="0">
                    <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                        <span>
                            <span class="block text-sm font-bold text-gray-900 dark:text-white">تفعيل نظام نقاط الولاء</span>
                            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">عند الإيقاف يتوقف كسب النقاط واستبدالها مع بقاء الأرصدة محفوظة.</span>
                        </span>
                        <span class="relative inline-flex shrink-0 items-center">
                            <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))
                                   class="peer sr-only">
                            <span class="relative h-7 w-12 rounded-full bg-gray-300 transition-colors peer-checked:bg-emerald-500 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-sheinPink after:absolute after:top-1 after:start-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-transform after:content-[''] peer-checked:after:-translate-x-5"></span>
                        </span>
                    </label>

                    <div>
                        <label for="earn_rate" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">النقاط المكتسبة لكل 1,000 د.ع</label>
                        <input id="earn_rate" type="number" name="earn_rate" step="0.01" min="0" max="1000" required
                               value="{{ old('earn_rate', rtrim(rtrim(number_format((float) $setting->earn_rate, 2, '.', ''), '0'), '.')) }}"
                               class="w-full rounded-xl border-2 {{ $errors->has('earn_rate') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                        <x-input-error :messages="$errors->get('earn_rate')" class="mt-2" />
                    </div>

                    <div>
                        <label for="point_value" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">قيمة النقطة عند الاستبدال (د.ع)</label>
                        <input id="point_value" type="number" name="point_value" step="0.01" min="0.01" max="100000" required
                               value="{{ old('point_value', rtrim(rtrim(number_format((float) $setting->point_value, 2, '.', ''), '0'), '.')) }}"
                               class="w-full rounded-xl border-2 {{ $errors->has('point_value') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                        <x-input-error :messages="$errors->get('point_value')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="min_redeem_points" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الحد الأدنى للاستبدال (نقطة)</label>
                            <input id="min_redeem_points" type="number" name="min_redeem_points" step="1" min="1" max="1000000" required
                                   value="{{ old('min_redeem_points', (int) $setting->min_redeem_points) }}"
                                   class="w-full rounded-xl border-2 {{ $errors->has('min_redeem_points') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('min_redeem_points')" class="mt-2" />
                        </div>
                        <div>
                            <label for="max_redeem_percent" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">أقصى نسبة خصم بالنقاط (%)</label>
                            <input id="max_redeem_percent" type="number" name="max_redeem_percent" step="1" min="1" max="100" required
                                   value="{{ old('max_redeem_percent', (int) $setting->max_redeem_percent) }}"
                                   class="w-full rounded-xl border-2 {{ $errors->has('max_redeem_percent') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('max_redeem_percent')" class="mt-2" />
                        </div>
                    </div>

                    @if($canManageLoyaltySettings)
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink py-3 font-bold text-white shadow-lg transition hover:bg-red-600">
                            <i class="fa-solid fa-floppy-disk"></i> حفظ الإعدادات
                        </button>
                    @endif
                </form>
            </div>
        </div>

        <!-- أرصدة العملاء -->
        <div class="xl:col-span-3">
            <div class="modern-admin-card overflow-hidden">
                <div class="flex flex-col gap-4 border-b border-gray-100 p-6 dark:border-gray-700 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-xl font-extrabold text-gray-900 dark:text-white"><i class="fa-solid fa-users ml-1 text-sheinPink"></i> أرصدة العملاء</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">يمكنك منح أو خصم نقاط يدوياً مع تسجيل السبب في سجل الحركات.</p>
                    </div>
                    <form action="{{ route('admin.loyalty.index') }}" method="GET" class="flex gap-2">
                        <input type="search" name="q" value="{{ $search }}" placeholder="بحث بالاسم أو البريد أو الهاتف..."
                               class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2 text-sm outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink/20 dark:border-gray-700 dark:bg-gray-900 md:w-56">
                        <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                            بحث
                        </button>
                    </form>
                </div>

                @if($customers->isEmpty())
                    <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fa-solid fa-user-slash mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                        {{ $search !== '' ? 'لا يوجد عملاء مطابقون لبحثك.' : 'لا يوجد عملاء مسجلون حتى الآن.' }}
                    </div>
                @else
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($customers as $customer)
                            <div class="p-5">
                                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-gray-900 dark:text-white">{{ $customer->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ $customer->email }}</p>
                                        @if($customer->phone)
                                            <p class="mt-0.5 text-xs text-gray-400" dir="ltr">{{ $customer->phone }}</p>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-extrabold text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                                            <i class="fa-solid fa-coins"></i> {{ number_format((int) $customer->loyalty_points) }} نقطة
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            = {{ number_format((int) $customer->loyalty_points * (float) $setting->point_value, 0) }} د.ع
                                        </span>
                                    </div>
                                </div>

                                @php
                                    $adjustErrors = $errors->get('points');
                                    $adjustOldPoints = old('points');
                                    $adjustOldDesc = old('description');
                                    $adjustHasErrors = $errors->has('points') || $errors->has('description') || $errors->has('loyalty_user_id');
                                    $adjustTarget = (string) old('loyalty_user_id', '');
                                    $adjustOpen = $adjustHasErrors && ($adjustTarget === '' || $adjustTarget === (string) $customer->id);
                                @endphp
                                @if($canAdjustPoints)
                                <details data-loyalty-adjust class="mt-3 rounded-xl border border-gray-100 bg-gray-50/70 dark:border-gray-700 dark:bg-gray-900/30" @if($adjustOpen) open @endif>
                                    <summary class="cursor-pointer list-none px-4 py-2.5 text-xs font-bold text-gray-600 transition hover:text-sheinPink dark:text-gray-300">
                                        <i class="fa-solid fa-pen-to-square ml-1"></i> تعديل نقاط العميل
                                    </summary>
                                    <form action="{{ route('admin.loyalty.points.adjust', $customer) }}" method="POST" class="grid grid-cols-1 gap-3 border-t border-gray-100 p-4 dark:border-gray-700 md:grid-cols-12"
                                          {{ $adjustOpen ? '' : 'hidden' }}>
                                        @csrf
                                        <input type="hidden" name="loyalty_user_id" value="{{ $customer->id }}">
                                        <div class="md:col-span-3">
                                            <label class="mb-1.5 block text-[11px] font-bold text-gray-600 dark:text-gray-400">عدد النقاط (سالب للخصم)</label>
                                            <input type="number" name="points" step="1" min="-1000000" max="1000000" required placeholder="مثال: 500 أو -200" value="{{ $adjustOldPoints }}"
                                                   class="w-full rounded-xl border-2 {{ $adjustErrors ? 'border-red-500' : 'border-transparent' }} bg-white p-2.5 text-sm font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                            @if($adjustErrors)
                                                <x-input-error :messages="$adjustErrors" class="mt-2" />
                                            @endif
                                        </div>
                                        <div class="md:col-span-5">
                                            <label class="mb-1.5 block text-[11px] font-bold text-gray-600 dark:text-gray-400">سبب التعديل (اختياري)</label>
                                            <input type="text" name="description" maxlength="255" placeholder="مثال: تعويض عن تأخر طلب سابق" value="{{ $adjustOldDesc }}"
                                                   class="w-full rounded-xl border-2 {{ $errors->has('description') ? 'border-red-500' : 'border-transparent' }} bg-white p-2.5 text-sm outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800">
                                            @if($errors->has('description'))
                                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                            @endif
                                        </div>
                                        <div class="flex items-end md:col-span-4">
                                            <button type="submit" class="w-full rounded-xl bg-gray-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                                                <i class="fa-solid fa-check ml-1"></i> تنفيذ التعديل
                                            </button>
                                        </div>
                                    </form>
                                </details>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-gray-100 p-4 dark:border-gray-700">
                        {{ $customers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- أحدث حركات النقاط -->
    <div class="modern-admin-card mt-6 overflow-hidden">
        <div class="border-b border-gray-100 p-6 dark:border-gray-700">
            <h2 class="text-xl font-extrabold text-gray-900 dark:text-white"><i class="fa-solid fa-clock-rotate-left ml-1 text-sheinPink"></i> أحدث حركات النقاط</h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">آخر 20 حركة كسب أو استبدال أو استرداد أو تعديل إداري.</p>
        </div>

        @if($transactions->isEmpty())
            <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                <i class="fa-solid fa-coins mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                لا توجد حركات نقاط حتى الآن.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3 font-bold">العميل</th>
                            <th class="px-5 py-3 font-bold">الحركة</th>
                            <th class="px-5 py-3 font-bold">النقاط</th>
                            <th class="px-5 py-3 font-bold">الرصيد بعدها</th>
                            <th class="px-5 py-3 font-bold">الطلب / الوصف</th>
                            <th class="px-5 py-3 font-bold">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($transactions as $transaction)
                            <tr class="transition hover:bg-gray-50/60 dark:hover:bg-gray-900/30">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $transaction->user?->name ?? 'عميل محذوف' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $transaction->user?->email }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $transaction->type_badge_classes }}">
                                        {{ $transaction->type_label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 font-extrabold {{ $transaction->points >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}" dir="ltr">
                                    {{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points) }}
                                </td>
                                <td class="px-5 py-4 font-bold text-gray-700 dark:text-gray-300">{{ number_format((int) $transaction->balance_after) }}</td>
                                <td class="max-w-xs px-5 py-4 text-xs text-gray-600 dark:text-gray-400">
                                    @if($transaction->order)
                                        <span class="block font-bold text-gray-800 dark:text-gray-200" dir="ltr">{{ $transaction->order->order_number }}</span>
                                    @endif
                                    @if($transaction->description)
                                        <span class="block">{{ $transaction->description }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-gray-500 dark:text-gray-400">{{ $transaction->created_at?->format('Y-m-d h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
