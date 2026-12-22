@extends('layouts.admin')

@section('title', 'برنامج الإحالة | لوحة التحكم')

@section('content')
    @php
        $canManageReferralSettings = auth()->user()->hasPermission('referrals.settings');
    @endphp
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">برنامج الإحالة</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">لكل عميل رابط دعوة خاص؛ عند تسجيل صديق عبر الرابط وتنفيذ أول طلب يحصل الطرفان على نقاط ولاء.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-bold {{ $setting->enabled() ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
                <i class="fa-solid {{ $setting->enabled() ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                {{ $setting->enabled() ? 'برنامج الإحالة مفعّل' : 'برنامج الإحالة متوقف' }}
            </span>
            @if($setting->exists && $canManageReferralSettings)
                <form action="{{ route('admin.referrals.settings.reset') }}" method="POST" data-confirm="سيتم حذف الإعدادات المخصصة وإعادة مكافآت الإحالة الافتراضية. هل أنت متأكد؟">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-600 transition hover:border-red-300 hover:text-red-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <i class="fa-solid fa-rotate-right ml-1"></i> استعادة الافتراضي
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(! $loyaltyEnabled)
        <div class="mb-6 rounded-2xl border border-yellow-200 bg-yellow-50 p-4 text-sm leading-7 text-yellow-800 dark:border-yellow-900/30 dark:bg-yellow-900/10 dark:text-yellow-300">
            <i class="fa-solid fa-triangle-exclamation ml-1"></i>
            نظام نقاط الولاء متوقف حالياً، لذا لن تُمنح مكافآت الإحالة الجديدة حتى تتم إعادة تفعيله من صفحة نقاط الولاء.
        </div>
    @endif

    <!-- بطاقات الملخص -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">إجمالي الإحالات</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</h3>
                <p class="mt-1 text-[11px] text-gray-400">قيد الانتظار: {{ number_format($stats['pending']) }}</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-xl text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">
                <i class="fa-solid fa-user-group"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">إحالات تمت مكافأتها</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['rewarded']) }}</h3>
                <p class="mt-1 text-[11px] text-gray-400">بعد أول طلب للعميل المدعو</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">نقاط الدعاة</p>
                <h3 class="text-2xl font-extrabold text-amber-600 dark:text-amber-400">{{ number_format($stats['referrer_points']) }}</h3>
                <p class="mt-1 text-[11px] text-gray-400">نقاط ممنوحة لأصحاب الروابط</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-xl text-amber-600 dark:bg-amber-900/30 dark:text-amber-400">
                <i class="fa-solid fa-gift"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">نقاط المدعوين</p>
                <h3 class="text-2xl font-extrabold text-sheinPink">{{ number_format($stats['referred_points']) }}</h3>
                <p class="mt-1 text-[11px] text-gray-400">نقاط ممنوحة للعملاء الجدد</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-pink-50 text-xl text-sheinPink dark:bg-pink-900/30">
                <i class="fa-solid fa-hand-holding-heart"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        <!-- إعدادات البرنامج -->
        <div class="xl:col-span-2">
            <div class="modern-admin-card p-6">
                <h2 class="mb-1 flex items-center gap-2 text-xl font-extrabold text-gray-900 dark:text-white">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-400"><i class="fa-solid fa-sliders"></i></span>
                    قواعد الإحالة
                </h2>
                <p class="mb-5 mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
                    عند تأكيد دفع العميل المدعو لأول طلب أو تسليمه تُضاف النقاط تلقائياً إلى محفظة الطرفين في نظام نقاط الولاء.
                    إذا أُلغي ذلك الطلب تُسحب المكافأة من الطرفين، ولا تُعاد إلا بعد تأكيد الدفع أو التسليم مجدداً.
                </p>

                @if(! $canManageReferralSettings)
                    <div class="mb-4 rounded-xl border border-amber-100 bg-amber-50/70 p-4 text-xs font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                        <i class="fa-solid fa-lock ml-1"></i> لا تملك صلاحية تعديل إعدادات برنامج الإحالة، يمكنك الاطلاع على القواعد فقط.
                    </div>
                @endif
                <form action="{{ route('admin.referrals.settings.update') }}" method="POST" class="space-y-5" @if(! $canManageReferralSettings) inert @endif>
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="is_enabled" value="0">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                        <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))
                               class="mt-0.5 h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                        <span>
                            <span class="block text-sm font-bold text-gray-900 dark:text-white">تفعيل برنامج الإحالة</span>
                            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">عند الإيقاف تستمر الروابط بالتسجيل لكن لا تُمنح مكافآت جديدة.</span>
                        </span>
                    </label>

                    <div>
                        <label for="referrer_points" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">مكافأة صاحب الدعوة (نقطة)</label>
                        <input id="referrer_points" type="number" name="referrer_points" step="1" min="0" max="1000000" required
                               value="{{ old('referrer_points', (int) $setting->referrer_points) }}"
                               class="w-full rounded-xl border-2 {{ $errors->has('referrer_points') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                        <x-input-error :messages="$errors->get('referrer_points')" class="mt-2" />
                    </div>

                    <div>
                        <label for="referred_points" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">مكافأة العميل المدعو (نقطة)</label>
                        <input id="referred_points" type="number" name="referred_points" step="1" min="0" max="1000000" required
                               value="{{ old('referred_points', (int) $setting->referred_points) }}"
                               class="w-full rounded-xl border-2 {{ $errors->has('referred_points') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                        <x-input-error :messages="$errors->get('referred_points')" class="mt-2" />
                    </div>

                    @if($canManageReferralSettings)
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink py-3 font-bold text-white shadow-lg transition hover:bg-red-600">
                            <i class="fa-solid fa-floppy-disk"></i> حفظ الإعدادات
                        </button>
                    @endif
                </form>
            </div>
        </div>

        <!-- قائمة الإحالات -->
        <div class="xl:col-span-3">
            <div class="modern-admin-card overflow-hidden">
                <div class="flex flex-col gap-4 border-b border-gray-100 p-6 dark:border-gray-700 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-xl font-extrabold text-gray-900 dark:text-white"><i class="fa-solid fa-user-plus ml-1 text-sheinPink"></i> سجل الإحالات</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">من دعا من، وحالة المكافأة لكل إحالة.</p>
                    </div>
                    <form action="{{ route('admin.referrals.index') }}" method="GET" class="flex gap-2">
                        <input type="search" name="q" value="{{ $search }}" placeholder="بحث بالاسم أو البريد أو الكود..."
                               class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2 text-sm outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink/20 dark:border-gray-700 dark:bg-gray-900 md:w-56">
                        <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                            بحث
                        </button>
                    </form>
                </div>

                @if($referrals->isEmpty())
                    <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fa-solid fa-user-plus mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                        {{ $search !== '' ? 'لا توجد إحالات مطابقة لبحثك.' : 'لا توجد إحالات مسجلة حتى الآن.' }}
                    </div>
                @else
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($referrals as $referral)
                            <div class="p-5">
                                <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                                    <div class="min-w-0 space-y-1.5 text-sm">
                                        <p class="text-gray-900 dark:text-white">
                                            <span class="font-extrabold">{{ $referral->referrer?->name ?? 'عميل محذوف' }}</span>
                                            <span class="mx-1 text-xs text-gray-400">دعا</span>
                                            <span class="font-extrabold text-sheinPink">{{ $referral->referred?->name ?? 'عميل محذوف' }}</span>
                                        </p>
                                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                            {{ $referral->referrer?->email }}
                                            @if($referral->referred?->email)
                                                <span class="mx-1 text-gray-300">←</span>
                                                {{ $referral->referred->email }}
                                            @endif
                                        </p>
                                        <p class="text-[11px] text-gray-400">
                                            كود الدعوة:
                                            <span class="font-bold text-gray-600 dark:text-gray-300" dir="ltr">{{ $referral->referral_code }}</span>
                                            <span class="mx-1">•</span>
                                            {{ $referral->created_at?->format('Y-m-d h:i A') }}
                                        </p>
                                    </div>
                                    <div class="flex flex-col items-start gap-2 md:items-end">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $referral->status_badge_classes }}">
                                            {{ $referral->status_label }}
                                        </span>
                                        <p class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                            <i class="fa-solid fa-coins ml-1 text-amber-500"></i>
                                            للداعي {{ number_format((int) $referral->referrer_points) }} • للمدعو {{ number_format((int) $referral->referred_points) }}
                                        </p>
                                        @if($referral->order)
                                            <a href="{{ route('admin.orders.show', $referral->order) }}" class="text-[11px] font-bold text-sheinPink hover:underline" dir="ltr">
                                                {{ $referral->order->order_number }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-gray-100 p-4 dark:border-gray-700">
                        {{ $referrals->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
