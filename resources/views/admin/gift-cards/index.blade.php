@extends('layouts.admin')

@section('title', 'بطاقات الهدايا | لوحة التحكم')

@section('content')
    @php
        $canManageGiftSettings = auth()->user()->hasPermission('gift_cards.settings');
        $canManageGiftCards = auth()->user()->hasPermission('gift_cards.cards');
    @endphp
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">بطاقات الهدايا</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">إدارة إعدادات بطاقات الهدايا، ومتابعة البطاقات الصادرة وأرصدتها وحركات الاستبدال والتعديل.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if($canManageGiftSettings)
                <form action="{{ route('admin.gift-cards.settings.toggle') }}" method="POST" class="inline-flex">
                    @csrf
                    @method('PATCH')
                    <button type="submit" role="switch" aria-checked="{{ $setting->enabled() ? 'true' : 'false' }}"
                            title="{{ $setting->enabled() ? 'اضغط لإيقاف إصدار بطاقات الهدايا الجديدة مؤقتاً' : 'اضغط لتفعيل نظام بطاقات الهدايا' }}"
                            class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold transition {{ $setting->enabled() ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900/40 dark:bg-emerald-900/30 dark:text-emerald-400' : 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-900/40 dark:bg-red-900/30 dark:text-red-400' }}">
                        <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors {{ $setting->enabled() ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600' }}">
                            <span class="h-4 w-4 rounded-full bg-white shadow transition-transform {{ $setting->enabled() ? '-translate-x-5' : 'translate-x-0' }}"></span>
                        </span>
                        <i class="fa-solid {{ $setting->enabled() ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                        {{ $setting->enabled() ? 'نظام بطاقات الهدايا مفعّل' : 'نظام بطاقات الهدايا متوقف' }}
                    </button>
                </form>
                @if($setting->exists)
                    <form action="{{ route('admin.gift-cards.settings.reset') }}" method="POST" data-confirm="سيتم حذف الإعدادات المخصصة وإعادة إعدادات بطاقات الهدايا الافتراضية. هل أنت متأكد؟">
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
                    {{ $setting->enabled() ? 'نظام بطاقات الهدايا مفعّل' : 'نظام بطاقات الهدايا متوقف' }}
                </span>
            @endif
        </div>
    </div>

    <!-- بطاقات الملخص -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">إجمالي البطاقات</p>
                <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format((int) $stats['total']) }}</h3>
                <p class="mt-1 text-[11px] text-gray-400">فعّالة: {{ number_format((int) $stats['active']) }} • مستخدمة: {{ number_format((int) $stats['used']) }} • معطّلة: {{ number_format((int) $stats['disabled']) }}</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-xl text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">
                <i class="fa-solid fa-gift"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">إجمالي القيم الصادرة</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ number_format((float) $stats['total_issued'], 0) }} <span class="text-xs font-bold">د.ع</span></h3>
                <p class="mt-1 text-[11px] text-gray-400">مجموع أرصدة الإصدار الأصلية</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>
        <div class="modern-admin-card flex items-center justify-between p-5">
            <div>
                <p class="mb-1 text-sm font-bold text-gray-500 dark:text-gray-400">إجمالي الأرصدة المتبقية</p>
                <h3 class="text-2xl font-extrabold text-sheinPink">{{ number_format((float) $stats['total_remaining'], 0) }} <span class="text-xs font-bold">د.ع</span></h3>
                <p class="mt-1 text-[11px] text-gray-400">المبالغ المتاحة للاستخدام حالياً</p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-pink-50 text-xl text-sheinPink dark:bg-pink-900/30">
                <i class="fa-solid fa-hand-holding-dollar"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        <!-- الإعدادات -->
        <div class="xl:col-span-2">
            <div class="modern-admin-card p-6">
                <h2 class="mb-1 flex items-center gap-2 text-xl font-extrabold text-gray-900 dark:text-white">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-pink-50 text-sheinPink dark:bg-pink-900/30">
                        <i class="fa-solid fa-sliders"></i>
                    </span>
                    إعدادات بطاقات الهدايا
                </h2>
                <p class="mb-5 mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
                    تحدد هذه الإعدادات حدود قيم بطاقات الهدايا عند استبدالها بالنقاط ومدة صلاحيتها. عند إيقاف النظام لا يمكن للعملاء استبدال بطاقات جديدة، وتبقى البطاقات الصادرة قابلة للاستخدام.
                </p>

                @if(! $canManageGiftSettings)
                    <div class="mb-4 rounded-xl border border-amber-100 bg-amber-50/70 p-4 text-xs font-bold leading-6 text-amber-800 dark:border-amber-900/30 dark:bg-amber-900/10 dark:text-amber-300">
                        <i class="fa-solid fa-lock ml-1"></i> لا تملك صلاحية تعديل إعدادات بطاقات الهدايا، يمكنك الاطلاع عليها فقط.
                    </div>
                @endif
                <form action="{{ route('admin.gift-cards.settings.update') }}" method="POST" class="space-y-5" @if(! $canManageGiftSettings) inert @endif>
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="is_enabled" value="0">
                    <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                        <span>
                            <span class="block text-sm font-bold text-gray-900 dark:text-white">تفعيل بيع بطاقات الهدايا</span>
                            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">عند الإيقاف يتوقف إصدار بطاقات جديدة، وتبقى البطاقات الصادرة قابلة للاستخدام.</span>
                        </span>
                        <span class="relative inline-flex shrink-0 items-center">
                            <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))
                                   class="peer sr-only">
                            <span class="relative h-7 w-12 rounded-full bg-gray-300 transition-colors peer-checked:bg-emerald-500 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-sheinPink after:absolute after:top-1 after:start-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-transform after:content-[''] peer-checked:after:-translate-x-5"></span>
                        </span>
                    </label>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="min_amount" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الحد الأدنى للقيمة (د.ع)</label>
                            <input id="min_amount" type="number" name="min_amount" step="1" min="1" max="10000000" required
                                   value="{{ old('min_amount', (int) $setting->min_amount) }}"
                                   class="w-full rounded-xl border-2 {{ $errors->has('min_amount') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('min_amount')" class="mt-2" />
                        </div>
                        <div>
                            <label for="max_amount" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">الحد الأقصى للقيمة (د.ع)</label>
                            <input id="max_amount" type="number" name="max_amount" step="1" min="1" max="10000000" required
                                   value="{{ old('max_amount', (int) $setting->max_amount) }}"
                                   class="w-full rounded-xl border-2 {{ $errors->has('max_amount') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                            <x-input-error :messages="$errors->get('max_amount')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <label for="expiry_days" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">مدة الصلاحية (بالأيام — 0 لبدون انتهاء)</label>
                        <input id="expiry_days" type="number" name="expiry_days" step="1" min="0" max="3650" required
                               value="{{ old('expiry_days', (int) $setting->expiry_days) }}"
                               class="w-full rounded-xl border-2 {{ $errors->has('expiry_days') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 font-bold outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                        <x-input-error :messages="$errors->get('expiry_days')" class="mt-2" />
                    </div>

                    @if($canManageGiftSettings)
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sheinPink py-3 font-bold text-white shadow-lg transition hover:bg-red-600">
                            <i class="fa-solid fa-floppy-disk"></i> حفظ الإعدادات
                        </button>
                    @endif
                </form>
            </div>
        </div>

        <!-- قائمة البطاقات -->
        <div class="xl:col-span-3">
            <div class="modern-admin-card overflow-hidden">
                <div class="flex flex-col gap-4 border-b border-gray-100 p-6 dark:border-gray-700 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-xl font-extrabold text-gray-900 dark:text-white"><i class="fa-solid fa-gift ml-1 text-sheinPink"></i> البطاقات الصادرة</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">بحث بالكود أو المستلم أو المشتري، وتصفية حسب الحالة.</p>
                    </div>
                    <form action="{{ route('admin.gift-cards.index') }}" method="GET" class="flex flex-wrap gap-2">
                        <input type="search" name="q" value="{{ $search }}" placeholder="بحث بالكود أو الاسم أو البريد..."
                               class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2 text-sm outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink/20 dark:border-gray-700 dark:bg-gray-900 md:w-52">
                        <select name="status" class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm outline-none transition focus:border-sheinPink focus:ring-2 focus:ring-sheinPink/20 dark:border-gray-700 dark:bg-gray-900">
                            <option value="" @selected(! $status)>كل الحالات</option>
                            <option value="active" @selected($status === 'active')>فعّالة</option>
                            <option value="used" @selected($status === 'used')>مستخدمة بالكامل</option>
                            <option value="disabled" @selected($status === 'disabled')>معطّلة</option>
                            <option value="expired" @selected($status === 'expired')>منتهية الصلاحية</option>
                        </select>
                        <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                            بحث
                        </button>
                    </form>
                </div>

                @if($cards->isEmpty())
                    <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fa-solid fa-gift mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                        {{ $search !== '' || $status ? 'لا توجد بطاقات مطابقة لخيارات البحث.' : 'لم تُصدر أي بطاقة هدايا حتى الآن.' }}
                    </div>
                @else
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($cards as $card)
                            <div class="p-5">
                                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                    <div class="min-w-0 space-y-1.5 text-sm">
                                        <p class="flex flex-wrap items-center gap-2">
                                            <span dir="ltr" class="font-mono text-base font-extrabold tracking-wider text-gray-900 dark:text-white">{{ $card->code }}</span>
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $card->status_badge_classes }}">
                                                {{ $card->status_label }}
                                            </span>
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            المشتري:
                                            <strong class="text-gray-800 dark:text-gray-200">{{ $card->purchaser?->name ?? '—' }}</strong>
                                            @if($card->purchaser?->email)
                                                <span dir="ltr" class="text-[11px]">({{ $card->purchaser->email }})</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            المستلم:
                                            <strong class="text-gray-800 dark:text-gray-200">{{ $card->recipient_name ?: '—' }}</strong>
                                            @if($card->recipient_email)
                                                <span dir="ltr" class="text-[11px]">({{ $card->recipient_email }})</span>
                                            @endif
                                            @if($card->recipient?->name)
                                                <span class="mr-1 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">حساب مسجّل</span>
                                            @endif
                                        </p>
                                        @if(filled($card->message))
                                            <p class="rounded-lg bg-gray-50 p-2 text-xs italic text-gray-600 dark:bg-gray-800/60 dark:text-gray-400">«{{ $card->message }}»</p>
                                        @endif
                                        <p class="text-[11px] text-gray-400">
                                            أُنشئت: {{ $card->created_at?->format('Y-m-d h:i A') }}
                                            @if($card->expires_at)
                                                <span class="mx-1">•</span> تنتهي: {{ $card->expires_at->format('Y-m-d') }}
                                            @endif
                                            @if($card->redeemed_at)
                                                <span class="mx-1">•</span> استُخدمت بالكامل: {{ $card->redeemed_at->format('Y-m-d') }}
                                            @endif
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 flex-col items-start gap-2 lg:items-end">
                                        <div class="text-left lg:text-right">
                                            <p class="text-[11px] font-bold text-gray-400">الرصيد المتبقي / الأصلي</p>
                                            <p class="text-lg font-extrabold text-sheinPink">{{ number_format((float) $card->balance, 0) }} <span class="text-xs font-bold text-gray-400">/ {{ number_format((float) $card->initial_balance, 0) }} د.ع</span></p>
                                        </div>

                                        @if($canManageGiftCards)
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($card->status === \App\Models\GiftCard::STATUS_ACTIVE)
                                                <form action="{{ route('admin.gift-cards.toggle', $card) }}" method="POST" data-confirm="سيتم تعطيل بطاقة الهدايا {{ $card->code }} ولن يتمكن أحد من استخدام رصيدها حتى إعادة تفعيلها. هل أنت متأكد؟">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-100 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-400">
                                                        <i class="fa-solid fa-ban ml-1"></i> تعطيل
                                                    </button>
                                                </form>
                                            @elseif($card->status === \App\Models\GiftCard::STATUS_DISABLED)
                                                <form action="{{ route('admin.gift-cards.toggle', $card) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-900/40 dark:bg-emerald-900/20 dark:text-emerald-400">
                                                        <i class="fa-solid fa-circle-check ml-1"></i> تفعيل
                                                    </button>
                                                </form>
                                            @endif
                                        </div>

                                        <details class="w-full min-w-[240px] rounded-xl border border-gray-100 bg-gray-50/60 p-3 text-xs dark:border-gray-700 dark:bg-gray-900/30">
                                            <summary class="cursor-pointer font-bold text-gray-700 dark:text-gray-300"><i class="fa-solid fa-sliders ml-1 text-sheinPink"></i> تعديل الرصيد</summary>
                                            <form action="{{ route('admin.gift-cards.adjust', $card) }}" method="POST" class="mt-3 space-y-2">
                                                @csrf
                                                <input type="number" name="amount" step="0.01" placeholder="موجب للزيادة، سالب للخصم" required
                                                       class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs outline-none transition focus:border-sheinPink dark:border-gray-700 dark:bg-gray-900">
                                                <input type="text" name="description" maxlength="255" placeholder="وصف التعديل (اختياري)"
                                                       class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs outline-none transition focus:border-sheinPink dark:border-gray-700 dark:bg-gray-900">
                                                <button type="submit" class="w-full rounded-lg bg-gray-900 px-3 py-2 text-xs font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                                                    تطبيق التعديل
                                                </button>
                                            </form>
                                        </details>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-gray-100 p-4 dark:border-gray-700">
                        {{ $cards->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- آخر الحركات -->
    <div class="modern-admin-card mt-6 overflow-hidden">
        <div class="border-b border-gray-100 p-6 dark:border-gray-700">
            <h2 class="text-xl font-extrabold text-gray-900 dark:text-white"><i class="fa-solid fa-clock-rotate-left ml-1 text-sheinPink"></i> آخر حركات بطاقات الهدايا</h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">سجل الإصدار والاستبدال والاسترجاع والتعديلات الإدارية (آخر 20 حركة).</p>
        </div>

        @if($transactions->isEmpty())
            <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                <i class="fa-solid fa-receipt mb-3 block text-4xl text-gray-300 dark:text-gray-600"></i>
                لا توجد حركات مسجلة بعد.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                        <tr>
                            <th class="whitespace-nowrap px-5 py-3 font-bold">التاريخ</th>
                            <th class="whitespace-nowrap px-5 py-3 font-bold">النوع</th>
                            <th class="whitespace-nowrap px-5 py-3 font-bold">البطاقة</th>
                            <th class="whitespace-nowrap px-5 py-3 font-bold">المبلغ</th>
                            <th class="whitespace-nowrap px-5 py-3 font-bold">الرصيد بعدها</th>
                            <th class="whitespace-nowrap px-5 py-3 font-bold">الطلب</th>
                            <th class="px-5 py-3 font-bold">الوصف</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($transactions as $transaction)
                            <tr class="transition hover:bg-gray-50/60 dark:hover:bg-gray-800/30">
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $transaction->created_at?->format('Y-m-d h:i A') }}</td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $transaction->type_badge_classes }}">
                                        {{ $transaction->type_label }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-bold text-gray-700 dark:text-gray-300" dir="ltr">{{ $transaction->giftCard?->code ?? '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 font-extrabold {{ (float) $transaction->amount >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ (float) $transaction->amount > 0 ? '+' : '' }}{{ number_format((float) $transaction->amount, 0) }} د.ع
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 font-bold text-gray-800 dark:text-gray-200">{{ number_format((float) $transaction->balance_after, 0) }} د.ع</td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs">
                                    @if($transaction->order)
                                        <a href="{{ route('admin.orders.show', $transaction->order) }}" class="font-bold text-sheinPink hover:underline" dir="ltr">{{ $transaction->order->order_number }}</a>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $transaction->description ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
